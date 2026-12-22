<?php

/**
 * FILE: FrameVotingModel.php
 *
 * PURPOSE:
 * Manages Family Frame Voting polls (`frame_voting_links`, `frame_voting_items`)
 * and visitor votes (`frame_votes`) with expiry validation and duplicate-vote
 * protection.
 *
 * RESPONSIBILITIES:
 * 1. Create private shareable voting links for 2–4 customer-selected frames.
 * 2. Retrieve polls and tally votes/percentages for the owning customer.
 * 3. Validate active, non-expired polls by share token for public visitors.
 * 4. Record visitor votes while blocking duplicate voting per voter fingerprint.
 *
 * CONNECTED MODEL:
 * ProductModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Family Frame Voting poll and vote tallying model.
 */
class FrameVotingModel extends Model
{
    protected $table            = 'frame_voting_links';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'customer_id',
        'share_token',
        'title',
        'expires_at',
        'is_active',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * FUNCTION: createVotingPoll()
     *
     * PURPOSE:
     * Creates a shareable Family Frame Voting link for 2 to 4 selected frames.
     *
     * WHY IT IS REQUIRED:
     * Allows customers to get opinions from friends and family before purchasing.
     *
     * @param list<int> $productIds
     *
     * @return array{ok: bool, message: string, share_token?: string}
     */
    public function createVotingPoll(
        int $customerId,
        string $title,
        array $productIds,
        int $validDays = 7,
        bool $attachTryons = true
    ): array {
        $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $productIds), static fn (int $id): bool => $id > 0)));
        if (count($uniqueIds) < 2 || count($uniqueIds) > 4) {
            return ['ok' => false, 'message' => 'Please select between 2 and 4 frames for your family voting poll.'];
        }

        $validDays   = max(1, min(14, $validDays));
        $shareToken  = bin2hex(random_bytes(10));
        $now         = date('Y-m-d H:i:s');
        $expiresAt   = date('Y-m-d H:i:s', strtotime('+' . $validDays . ' days'));
        $tryonByProd = $attachTryons ? $this->getLatestTryOnSnapshots($customerId) : [];

        $this->db->transBegin();

        $this->insert([
            'customer_id' => $customerId,
            'share_token' => $shareToken,
            'title'       => $title,
            'expires_at'  => $expiresAt,
            'is_active'   => 1,
        ]);
        $linkId = (int) $this->getInsertID();

        foreach ($uniqueIds as $pid) {
            $row = [
                'voting_link_id' => $linkId,
                'product_id'     => $pid,
                'created_at'     => $now,
            ];
            if (! empty($tryonByProd[$pid]['image_path'])) {
                $row['tryon_image_path'] = (string) $tryonByProd[$pid]['image_path'];
            }
            $this->db->table('frame_voting_items')->insert($row);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => 'Could not create voting poll.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Voting link created! Share it with friends & family.', 'share_token' => $shareToken];
    }

    /**
     * FUNCTION: saveTryOnSnapshot()
     *
     * PURPOSE:
     * Saves a customer's validated Virtual Try-On snapshot image path for reuse
     * inside Family Frame Voting polls.
     *
     * WHY IT IS REQUIRED:
     * Lets customers attach photos of themselves trying frames to family polls.
     */
    public function saveTryOnSnapshot(int $customerId, int $productId, string $imagePath): int
    {
        $this->db->table('customer_tryon_snapshots')->insert([
            'customer_id' => $customerId,
            'product_id'  => $productId,
            'image_path'  => $imagePath,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * FUNCTION: getLatestTryOnSnapshots()
     *
     * PURPOSE:
     * Returns the most recent Virtual Try-On snapshot per product owned by `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Displays saved try-on thumbnails when building a Family Frame Voting poll.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLatestTryOnSnapshots(int $customerId): array
    {
        $rows = $this->db->table('customer_tryon_snapshots')
            ->where('customer_id', $customerId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $pid = (int) $row['product_id'];
            if (! isset($map[$pid])) {
                $map[$pid] = $row;
            }
        }

        return $map;
    }

    /**
     * FUNCTION: getCustomerPollsWithResults()
     *
     * PURPOSE:
     * Fetches all polls owned by `$customerId` along with candidate frames,
     * vote counts, percentages, and recent visitor comments.
     *
     * WHY IT IS REQUIRED:
     * Lets customers compare family feedback and pick the winning frame.
     *
     * @return list<array<string, mixed>>
     */
    public function getCustomerPollsWithResults(int $customerId): array
    {
        $polls = $this->where('customer_id', $customerId)->orderBy('id', 'DESC')->findAll();
        foreach ($polls as &$poll) {
            $poll = $this->hydratePollDetails($poll);
        }

        return $polls;
    }

    /**
     * FUNCTION: findPublicPollByToken()
     *
     * PURPOSE:
     * Loads a voting poll by share token for visitors, flagging expired or closed links.
     *
     * WHY IT IS REQUIRED:
     * Enforces link expiry and prevents exposing private customer account details.
     *
     * @return array<string, mixed>|null
     */
    public function findPublicPollByToken(string $shareToken): ?array
    {
        $poll = $this->where('share_token', trim($shareToken))->first();
        if (! $poll) {
            return null;
        }

        return $this->hydratePollDetails($poll);
    }

    /**
     * FUNCTION: castVote()
     *
     * PURPOSE:
     * Records a visitor's vote on an active, non-expired poll if the candidate
     * belongs to the poll and the visitor fingerprint has not already voted.
     *
     * WHY IT IS REQUIRED:
     * Enforces basic voting restrictions (expiry + 1 vote per visitor fingerprint).
     *
     * @return array{ok: bool, message: string}
     */
    public function castVote(
        string $shareToken,
        int $productId,
        string $voterFingerprint,
        string $voterName = '',
        string $comment = ''
    ): array {
        $poll = $this->where('share_token', trim($shareToken))->first();
        if (! $poll || (int) $poll['is_active'] !== 1) {
            return ['ok' => false, 'message' => 'This voting poll is no longer active.'];
        }

        if (strtotime((string) $poll['expires_at']) < time()) {
            return ['ok' => false, 'message' => 'This voting link has expired.'];
        }

        $linkId = (int) $poll['id'];

        $validItem = $this->db->table('frame_voting_items')
            ->where(['voting_link_id' => $linkId, 'product_id' => $productId])
            ->countAllResults();

        if ($validItem === 0) {
            return ['ok' => false, 'message' => 'Selected frame is not part of this poll.'];
        }

        $fingerprintHash = hash('sha256', $linkId . '|' . $voterFingerprint);
        $alreadyVoted    = $this->db->table('frame_votes')
            ->where(['voting_link_id' => $linkId, 'voter_fingerprint_hash' => $fingerprintHash])
            ->countAllResults();

        if ($alreadyVoted > 0) {
            return ['ok' => false, 'message' => 'You have already voted on this poll. Thank you!'];
        }

        $this->db->table('frame_votes')->insert([
            'voting_link_id'         => $linkId,
            'product_id'             => $productId,
            'voter_name'             => $voterName !== '' ? $voterName : 'Family / Friend',
            'voter_comment'          => $comment !== '' ? $comment : null,
            'voter_fingerprint_hash' => $fingerprintHash,
            'created_at'             => date('Y-m-d H:i:s'),
        ]);

        return ['ok' => true, 'message' => 'Your vote has been recorded!'];
    }

    /**
     * @param array<string, mixed> $poll
     *
     * @return array<string, mixed>
     */
    private function hydratePollDetails(array $poll): array
    {
        $linkId = (int) $poll['id'];
        $items  = $this->db->table('frame_voting_items fvi')
            ->select(
                'p.id, p.name, p.slug, p.selling_price, p.frame_shape, p.frame_material, '
                . 'p.frame_color, b.name AS brand_name, pi.image_path AS primary_image, fvi.tryon_image_path'
            )
            ->join('products p', 'p.id = fvi.product_id')
            ->join('brands b', 'b.id = p.brand_id')
            ->join('product_images pi', 'pi.product_id = p.id AND pi.is_primary = 1', 'left')
            ->where('fvi.voting_link_id', $linkId)
            ->get()
            ->getResultArray();

        $votes = $this->db->table('frame_votes')
            ->where('voting_link_id', $linkId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $countsByProduct = [];
        foreach ($votes as $v) {
            $pid                     = (int) $v['product_id'];
            $countsByProduct[$pid] = ($countsByProduct[$pid] ?? 0) + 1;
        }

        $totalVotes = count($votes);
        foreach ($items as &$item) {
            $pid                  = (int) $item['id'];
            $count                = $countsByProduct[$pid] ?? 0;
            $item['vote_count']   = $count;
            $item['vote_percent'] = $totalVotes > 0 ? (int) round(($count / $totalVotes) * 100) : 0;
        }

        $poll['items']       = $items;
        $poll['votes']       = $votes;
        $poll['total_votes'] = $totalVotes;
        $poll['is_expired']  = strtotime((string) $poll['expires_at']) < time();

        return $poll;
    }
}
