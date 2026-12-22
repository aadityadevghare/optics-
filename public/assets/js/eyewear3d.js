/**
 * FILE: eyewear3d.js
 *
 * PURPOSE:
 * Optional, self-contained, zero-CDN WebGL 3D volumetric eyewear engine for
 * Optical Stop product detail pages (`/product/{slug}`).
 *
 * CAPABILITIES:
 * - Exposes `window.OpticalStop3DRenderer(canvas, spec, opts)` for reuse by both
 *   the 360-degree Interactive 3D Studio viewer AND the 3D Camera Virtual Try-On overlay.
 * - Constructs true 3D solid eyewear geometry (extruded rims, translucent AR/polarized
 *   3D curved lenses, sculpted bridge, nose-pad arms & pads, hinges, full-length
 *   tapered temples & ear tips) parameterized by the product's database dimensions,
 *   shape, material, colour, rim type, and category.
 *
 * LOCATION:
 * public/assets/js/
 */
(function () {
    "use strict";

    function createEyewear3DRenderer(canvas, spec, opts) {
        opts = opts || {};
        var preserveBuf = Boolean(opts.preserveDrawingBuffer);

        var gl = canvas.getContext("webgl", {
            antialias: true,
            alpha: true,
            preserveDrawingBuffer: preserveBuf
        }) || canvas.getContext("experimental-webgl", {
            antialias: true,
            alpha: true,
            preserveDrawingBuffer: preserveBuf
        });

        if (!gl) {
            return null;
        }

        var shape = (spec.shape || "Rectangle").toLowerCase();
        var material = (spec.material || "Acetate").toLowerCase();
        var colorName = (spec.color || "Matte Black").toLowerCase();
        var rimType = (spec.rim || "Full-Rim").toLowerCase();
        var category = (spec.category || "spectacles").toLowerCase();
        var lensMm = parseFloat(spec.lensMm || "52") || 52;
        var bridgeMm = parseFloat(spec.bridgeMm || "18") || 18;
        var templeMm = parseFloat(spec.templeMm || "142") || 142;

        function resolveFramePalette(name, mat) {
            var isMetal = mat.indexOf("titanium") !== -1 || mat.indexOf("steel") !== -1;
            var shininess = isMetal ? 92.0 : 42.0;
            var rgb = [0.11, 0.13, 0.16];

            if (name.indexOf("tortoise") !== -1 || name.indexOf("brown") !== -1 || name.indexOf("amber") !== -1) {
                rgb = [0.46, 0.24, 0.10];
                shininess = 58.0;
            } else if (name.indexOf("crimson") !== -1 || name.indexOf("burgundy") !== -1) {
                rgb = [0.54, 0.11, 0.19];
                shininess = 56.0;
            } else if (name.indexOf("gunmetal") !== -1 || name.indexOf("silver") !== -1) {
                rgb = [0.56, 0.60, 0.65];
                shininess = 110.0;
            } else if (name.indexOf("cobalt") !== -1 || name.indexOf("blue") !== -1) {
                rgb = [0.12, 0.34, 0.72];
                shininess = 36.0;
            } else if (name.indexOf("gold") !== -1 || name.indexOf("brass") !== -1) {
                rgb = [0.80, 0.64, 0.30];
                shininess = 115.0;
            } else if (name.indexOf("plum") !== -1 || name.indexOf("charcoal") !== -1) {
                rgb = [0.23, 0.16, 0.24];
                shininess = 54.0;
            }

            return { rgb: rgb, shininess: shininess, isMetal: isMetal };
        }

        var palette = resolveFramePalette(colorName, material);

        var vsSrc = [
            "attribute vec3 aPos;",
            "attribute vec3 aNorm;",
            "uniform mat4 uMvp;",
            "uniform mat4 uModel;",
            "varying vec3 vNormal;",
            "varying vec3 vPos;",
            "void main() {",
            "  vec4 wp = uModel * vec4(aPos, 1.0);",
            "  vPos = wp.xyz;",
            "  vNormal = normalize((uModel * vec4(aNorm, 0.0)).xyz);",
            "  gl_Position = uMvp * vec4(aPos, 1.0);",
            "}"
        ].join("\n");

        var fsSrc = [
            "precision mediump float;",
            "varying vec3 vNormal;",
            "varying vec3 vPos;",
            "uniform vec3 uColor;",
            "uniform float uAlpha;",
            "uniform float uShininess;",
            "uniform vec3 uCamPos;",
            "void main() {",
            "  vec3 N = normalize(vNormal);",
            "  if (!gl_FrontFacing) N = -N;",
            "  vec3 V = normalize(uCamPos - vPos);",
            "  vec3 L1 = normalize(vec3(2.2, 3.4, 3.2));",
            "  vec3 L2 = normalize(vec3(-2.6, 1.5, -2.2));",
            "  vec3 L3 = normalize(vec3(0.0, -2.5, 1.0));",
            "  float diff1 = max(dot(N, L1), 0.0);",
            "  float diff2 = max(dot(N, L2), 0.0) * 0.48;",
            "  float diff3 = max(dot(N, L3), 0.0) * 0.20;",
            "  vec3 H1 = normalize(L1 + V);",
            "  vec3 H2 = normalize(L2 + V);",
            "  float spec = pow(max(dot(N, H1), 0.0), uShininess) * 0.58 + pow(max(dot(N, H2), 0.0), uShininess * 0.7) * 0.25;",
            "  float fresnel = pow(1.0 - max(dot(N, V), 0.0), 3.0) * 0.22;",
            "  vec3 lit = uColor * (0.28 + diff1 * 0.72 + diff2 + diff3) + vec3(spec) + vec3(0.85, 0.96, 0.98) * fresnel;",
            "  gl_FragColor = vec4(lit, uAlpha);",
            "}"
        ].join("\n");

        function compileShader(type, src) {
            var s = gl.createShader(type);
            gl.shaderSource(s, src);
            gl.compileShader(s);
            return s;
        }

        var prog = gl.createProgram();
        gl.attachShader(prog, compileShader(gl.VERTEX_SHADER, vsSrc));
        gl.attachShader(prog, compileShader(gl.FRAGMENT_SHADER, fsSrc));
        gl.linkProgram(prog);
        gl.useProgram(prog);

        var aPosLoc = gl.getAttribLocation(prog, "aPos");
        var aNormLoc = gl.getAttribLocation(prog, "aNorm");
        var uMvpLoc = gl.getUniformLocation(prog, "uMvp");
        var uModelLoc = gl.getUniformLocation(prog, "uModel");
        var uColorLoc = gl.getUniformLocation(prog, "uColor");
        var uAlphaLoc = gl.getUniformLocation(prog, "uAlpha");
        var uShininessLoc = gl.getUniformLocation(prog, "uShininess");
        var uCamPosLoc = gl.getUniformLocation(prog, "uCamPos");

        function matIdentity() {
            return new Float32Array([1,0,0,0, 0,1,0,0, 0,0,1,0, 0,0,0,1]);
        }
        function matMul(a, b) {
            var out = new Float32Array(16);
            for (var col = 0; col < 4; col++) {
                for (var row = 0; row < 4; row++) {
                    out[col * 4 + row] =
                        a[0 * 4 + row] * b[col * 4 + 0] +
                        a[1 * 4 + row] * b[col * 4 + 1] +
                        a[2 * 4 + row] * b[col * 4 + 2] +
                        a[3 * 4 + row] * b[col * 4 + 3];
                }
            }
            return out;
        }
        function matPerspective(fovRad, aspect, near, far) {
            var f = 1.0 / Math.tan(fovRad / 2);
            var nf = 1 / (near - far);
            return new Float32Array([
                f / aspect, 0, 0, 0,
                0, f, 0, 0,
                0, 0, (far + near) * nf, -1,
                0, 0, 2 * far * near * nf, 0
            ]);
        }
        function matTranslate(x, y, z) {
            var m = matIdentity();
            m[12] = x; m[13] = y; m[14] = z;
            return m;
        }
        function matRotateY(rad) {
            var c = Math.cos(rad), s = Math.sin(rad);
            return new Float32Array([c,0,-s,0, 0,1,0,0, s,0,c,0, 0,0,0,1]);
        }
        function matRotateX(rad) {
            var c = Math.cos(rad), s = Math.sin(rad);
            return new Float32Array([1,0,0,0, 0,c,s,0, 0,-s,c,0, 0,0,0,1]);
        }
        function matRotateZ(rad) {
            var c = Math.cos(rad), s = Math.sin(rad);
            return new Float32Array([c,s,0,0, -s,c,0,0, 0,0,1,0, 0,0,0,1]);
        }
        function matScale(s) {
            return new Float32Array([s,0,0,0, 0,s,0,0, 0,0,s,0, 0,0,0,1]);
        }

        function createMeshBucket(color, alpha, shininess) {
            return { positions: [], normals: [], color: color, alpha: alpha, shininess: shininess };
        }

        function pushQuad(bucket, p0, p1, p2, p3) {
            var ux = p1[0] - p0[0], uy = p1[1] - p0[1], uz = p1[2] - p0[2];
            var vx = p2[0] - p0[0], vy = p2[1] - p0[1], vz = p2[2] - p0[2];
            var nx = uy * vz - uz * vy;
            var ny = uz * vx - ux * vz;
            var nz = ux * vy - uy * vx;
            var len = Math.hypot(nx, ny, nz) || 1;
            nx /= len; ny /= len; nz /= len;
            var verts = [p0, p1, p2, p0, p2, p3];
            for (var i = 0; i < 6; i++) {
                bucket.positions.push(verts[i][0], verts[i][1], verts[i][2]);
                bucket.normals.push(nx, ny, nz);
            }
        }

        function pushTri(bucket, p0, p1, p2) {
            var ux = p1[0] - p0[0], uy = p1[1] - p0[1], uz = p1[2] - p0[2];
            var vx = p2[0] - p0[0], vy = p2[1] - p0[1], vz = p2[2] - p0[2];
            var nx = uy * vz - uz * vy;
            var ny = uz * vx - ux * vz;
            var nz = ux * vy - uy * vx;
            var len = Math.hypot(nx, ny, nz) || 1;
            nx /= len; ny /= len; nz /= len;
            var verts = [p0, p1, p2];
            for (var i = 0; i < 3; i++) {
                bucket.positions.push(verts[i][0], verts[i][1], verts[i][2]);
                bucket.normals.push(nx, ny, nz);
            }
        }

        function addTubeAlongPath(bucket, pts, halfW, halfD, closed) {
            var n = pts.length;
            var rings = [];
            for (var i = 0; i < n; i++) {
                var prev = pts[closed ? (i - 1 + n) % n : Math.max(0, i - 1)];
                var next = pts[closed ? (i + 1) % n : Math.min(n - 1, i + 1)];
                var tx = next[0] - prev[0], ty = next[1] - prev[1], tz = next[2] - prev[2];
                var tlen = Math.hypot(tx, ty, tz) || 1;
                tx /= tlen; ty /= tlen; tz /= tlen;

                var rx = 0, ry = 0, rz = 1;
                if (Math.abs(tz) > 0.85) { rx = 0; ry = 1; rz = 0; }
                var bx = ty * rz - tz * ry;
                var by = tz * rx - tx * rz;
                var bz = tx * ry - ty * rx;
                var blen = Math.hypot(bx, by, bz) || 1;
                bx /= blen; by /= blen; bz /= blen;

                var nx = by * tz - bz * ty;
                var ny = bz * tx - bx * tz;
                var nz = bx * ty - by * tx;

                var p = pts[i];
                rings.push([
                    [p[0] + bx * halfW + nx * halfD, p[1] + by * halfW + ny * halfD, p[2] + bz * halfW + nz * halfD],
                    [p[0] - bx * halfW + nx * halfD, p[1] - by * halfW + ny * halfD, p[2] - bz * halfW + nz * halfD],
                    [p[0] - bx * halfW - nx * halfD, p[1] - by * halfW - ny * halfD, p[2] - bz * halfW - nz * halfD],
                    [p[0] + bx * halfW - nx * halfD, p[1] + by * halfW - ny * halfD, p[2] + bz * halfW - nz * halfD]
                ]);
            }

            var segs = closed ? n : n - 1;
            for (var j = 0; j < segs; j++) {
                var r0 = rings[j];
                var r1 = rings[(j + 1) % n];
                for (var k = 0; k < 4; k++) {
                    var kn = (k + 1) % 4;
                    pushQuad(bucket, r0[k], r1[k], r1[kn], r0[kn]);
                }
            }
            if (!closed && n >= 2) {
                pushQuad(bucket, rings[0][3], rings[0][2], rings[0][1], rings[0][0]);
                var last = rings[n - 1];
                pushQuad(bucket, last[0], last[1], last[2], last[3]);
            }
        }

        function sampleLensContour(shapeKey, rx, ry, side) {
            var pts = [];
            var segs = 36;
            for (var i = 0; i < segs; i++) {
                var t = (i / segs) * Math.PI * 2;
                var ct = Math.cos(t), st = Math.sin(t);
                var lx = 0, ly = 0;

                if (shapeKey.indexOf("round") !== -1) {
                    lx = ct * rx * 0.92;
                    ly = st * rx * 0.90;
                } else if (shapeKey.indexOf("aviator") !== -1) {
                    lx = ct * rx * (1 - 0.14 * Math.max(0, -st));
                    ly = st * ry * (st > 0 ? 0.78 : 1.15);
                    if (st < 0) lx += side * (-st) * rx * 0.14;
                } else if (shapeKey.indexOf("cat") !== -1) {
                    var sx = Math.sign(ct) * Math.pow(Math.abs(ct), 0.72);
                    var sy = Math.sign(st) * Math.pow(Math.abs(st), 0.78);
                    lx = sx * rx;
                    ly = sy * ry * 0.76;
                    if (st > 0 && ct * side > 0) {
                        ly += (ct * side) * st * ry * 0.42;
                        lx += side * st * rx * 0.14;
                    }
                    if (st < 0 && ct * side > 0) {
                        lx -= side * (-st) * rx * 0.10;
                    }
                } else if (shapeKey.indexOf("wayfarer") !== -1) {
                    lx = Math.sign(ct) * Math.pow(Math.abs(ct), 0.52) * rx;
                    ly = Math.sign(st) * Math.pow(Math.abs(st), 0.55) * ry * 0.9;
                    if (st > 0) lx *= 1.06;
                    if (st < 0) lx *= 0.90;
                } else {
                    lx = Math.sign(ct) * Math.pow(Math.abs(ct), 0.45) * rx;
                    ly = Math.sign(st) * Math.pow(Math.abs(st), 0.45) * ry * 0.80;
                }
                pts.push([lx, ly]);
            }
            return pts;
        }

        var buckets = [];
        var unitScale = 0.025;
        var totalFrontCenterZ = opts.centerFrontAtOrigin ? 0.0 : 0.55;

        if (category.indexOf("contact") !== -1) {
            var podBucket = createMeshBucket([0.88, 0.93, 0.96], 1.0, 96.0);
            var lensBowlBucket = createMeshBucket([0.38, 0.82, 0.86], 0.56, 120.0);

            var ringPts = [];
            for (var r = 0; r < 32; r++) {
                var a = (r / 32) * Math.PI * 2;
                ringPts.push([Math.cos(a) * 0.88, -0.25, Math.sin(a) * 0.88]);
            }
            if (!opts.centerFrontAtOrigin) {
                addTubeAlongPath(podBucket, ringPts, 0.14, 0.14, true);
            }

            var rings = 14, slices = 32;
            for (var ri = 0; ri < rings; ri++) {
                var phi0 = (ri / rings) * (Math.PI * 0.44);
                var phi1 = ((ri + 1) / rings) * (Math.PI * 0.44);
                for (var si = 0; si < slices; si++) {
                    var th0 = (si / slices) * Math.PI * 2;
                    var th1 = ((si + 1) / slices) * Math.PI * 2;
                    var R = 0.72;
                    var p00 = [R * Math.sin(phi0) * Math.cos(th0), R * (Math.cos(phi0) - 0.65), R * Math.sin(phi0) * Math.sin(th0)];
                    var p10 = [R * Math.sin(phi1) * Math.cos(th0), R * (Math.cos(phi1) - 0.65), R * Math.sin(phi1) * Math.sin(th0)];
                    var p11 = [R * Math.sin(phi1) * Math.cos(th1), R * (Math.cos(phi1) - 0.65), R * Math.sin(phi1) * Math.sin(th1)];
                    var p01 = [R * Math.sin(phi0) * Math.cos(th1), R * (Math.cos(phi0) - 0.65), R * Math.sin(phi0) * Math.sin(th1)];
                    pushQuad(lensBowlBucket, p00, p10, p11, p01);
                }
            }
            buckets.push(podBucket, lensBowlBucket);
        } else {
            var frameBucket = createMeshBucket(palette.rgb, 1.0, palette.shininess);
            var nosePadBucket = createMeshBucket([0.88, 0.90, 0.94], 0.92, 60.0);
            var accentBucket = createMeshBucket([0.78, 0.80, 0.84], 1.0, 120.0);

            var isSun = category.indexOf("sunglass") !== -1;
            var lensColor = [0.76, 0.93, 0.96];
            var lensAlpha = 0.24;
            if (isSun) {
                lensAlpha = 0.80;
                if (colorName.indexOf("gold") !== -1) lensColor = [0.12, 0.22, 0.16];
                else if (colorName.indexOf("plum") !== -1) lensColor = [0.24, 0.12, 0.24];
                else lensColor = [0.09, 0.12, 0.14];
            }
            var lensBucket = createMeshBucket(lensColor, lensAlpha, 128.0);

            var rx = (lensMm * 0.5) * unitScale;
            var ry = rx * 0.72;
            var halfBridge = (bridgeMm * 0.5) * unitScale;
            var centerOffsetX = halfBridge + rx * 0.96;
            var rimThickness = (rimType.indexOf("rimless") !== -1) ? 0.015 : (palette.isMetal ? 0.028 : 0.042);
            var rimDepth = (rimType.indexOf("rimless") !== -1) ? 0.018 : (palette.isMetal ? 0.028 : 0.042);
            var templeLen = opts.headOcclusion
                ? Math.min(2.35, Math.max(1.85, templeMm * unitScale * 0.50))
                : Math.min(155, Math.max(120, templeMm)) * unitScale;

            function faceZ(worldX) {
                return totalFrontCenterZ - 0.065 * (worldX * worldX);
            }

            [-1, 1].forEach(function (side) {
                var cx = side * centerOffsetX;
                var contour = sampleLensContour(shape, rx, ry, side);
                var rimPts = [];
                var lensCenter = [cx, 0, faceZ(cx) + 0.025];

                for (var i = 0; i < contour.length; i++) {
                    var px = cx + contour[i][0];
                    var py = contour[i][1];
                    rimPts.push([px, py, faceZ(px)]);
                }

                if (rimType.indexOf("rimless") === -1) {
                    addTubeAlongPath(frameBucket, rimPts, rimThickness, rimDepth, true);
                } else {
                    var innerPt = [cx - side * rx * 0.94, ry * 0.12, faceZ(cx - side * rx * 0.94)];
                    var outerPt = [cx + side * rx * 0.96, ry * 0.16, faceZ(cx + side * rx * 0.96)];
                    addTubeAlongPath(accentBucket, [innerPt, [innerPt[0], innerPt[1], innerPt[2] - 0.06]], 0.03, 0.025, false);
                    addTubeAlongPath(accentBucket, [outerPt, [outerPt[0], outerPt[1], outerPt[2] - 0.07]], 0.03, 0.025, false);
                }

                for (var k = 0; k < rimPts.length; k++) {
                    var a = rimPts[k];
                    var b = rimPts[(k + 1) % rimPts.length];
                    var aIn = [a[0], a[1], a[2] - 0.014];
                    var bIn = [b[0], b[1], b[2] - 0.014];
                    var lcBack = [lensCenter[0], lensCenter[1], lensCenter[2] - 0.03];
                    pushTri(lensBucket, lensCenter, a, b);
                    pushTri(lensBucket, lcBack, bIn, aIn);
                }

                var lugX = cx + side * (rx * 1.03);
                var lugY = ry * 0.24;
                var lugZ = faceZ(lugX);
                var hingeEnd = [lugX + side * 0.08, lugY, lugZ - 0.10];
                addTubeAlongPath(frameBucket, [[lugX - side * 0.04, lugY, lugZ], hingeEnd], rimThickness * 0.85, 0.048, false);
                addTubeAlongPath(accentBucket, [hingeEnd, [hingeEnd[0], hingeEnd[1], hingeEnd[2] - 0.08]], 0.028, 0.028, false);

                var tStart = hingeEnd[2] - 0.04;
                var templePts = opts.headOcclusion
                    ? [
                        [hingeEnd[0], lugY, tStart],
                        [hingeEnd[0] - side * 0.03, lugY, tStart - templeLen * 0.36],
                        [hingeEnd[0] - side * 0.10, lugY - 0.01, tStart - templeLen * 0.72],
                        [hingeEnd[0] - side * 0.18, lugY - 0.09, tStart - templeLen * 0.90],
                        [hingeEnd[0] - side * 0.26, lugY - 0.26, tStart - templeLen * 1.00]
                    ]
                    : [
                        [hingeEnd[0], lugY, tStart],
                        [hingeEnd[0] + side * 0.06, lugY, tStart - templeLen * 0.35],
                        [hingeEnd[0] + side * 0.07, lugY - 0.01, tStart - templeLen * 0.70],
                        [hingeEnd[0] + side * 0.01, lugY - 0.11, tStart - templeLen * 0.88],
                        [hingeEnd[0] - side * 0.08, lugY - 0.36, tStart - templeLen * 0.99]
                    ];
                addTubeAlongPath(frameBucket, templePts, 0.028, 0.042, false);

                var npRootX = cx - side * (rx * 0.85);
                var npStem = [
                    [npRootX, ry * 0.05, faceZ(npRootX) - 0.02],
                    [npRootX - side * 0.04, -ry * 0.08, faceZ(npRootX) - 0.14],
                    [npRootX - side * 0.02, -ry * 0.16, faceZ(npRootX) - 0.18]
                ];
                addTubeAlongPath(accentBucket, npStem, 0.014, 0.014, false);

                var padCenter = npStem[2];
                var padOval = [
                    [padCenter[0], padCenter[1] + 0.07, padCenter[2]],
                    [padCenter[0], padCenter[1], padCenter[2] - 0.045],
                    [padCenter[0], padCenter[1] - 0.07, padCenter[2]],
                    [padCenter[0], padCenter[1], padCenter[2] + 0.045]
                ];
                addTubeAlongPath(nosePadBucket, padOval, 0.018, 0.018, true);
            });

            var bLeftX = -halfBridge * 1.05;
            var bRightX = halfBridge * 1.05;
            var bY = ry * (shape.indexOf("aviator") !== -1 ? 0.35 : 0.20);
            var bridgePts = [
                [bLeftX, bY, faceZ(bLeftX)],
                [bLeftX * 0.45, bY + 0.07, faceZ(bLeftX * 0.45) + 0.03],
                [0, bY + 0.09, faceZ(0) + 0.04],
                [bRightX * 0.45, bY + 0.07, faceZ(bRightX * 0.45) + 0.03],
                [bRightX, bY, faceZ(bRightX)]
            ];
            addTubeAlongPath(frameBucket, bridgePts, palette.isMetal ? 0.026 : 0.046, 0.044, false);

            if (shape.indexOf("aviator") !== -1) {
                var browY = ry * 0.78;
                var browPts = [
                    [-halfBridge * 1.65, browY, faceZ(-halfBridge * 1.65)],
                    [0, browY + 0.04, faceZ(0) + 0.02],
                    [halfBridge * 1.65, browY, faceZ(halfBridge * 1.65)]
                ];
                addTubeAlongPath(frameBucket, browPts, 0.022, 0.022, false);
            }

            buckets.push(frameBucket, accentBucket, nosePadBucket, lensBucket);
        }

        // Invisible 3D Head Depth Occluder sized strictly inside cheek-width (narrower than hinges)
        // Hides far temple sticks and curves near temple cleanly along cheek to ear
        var occluderBucket = null;
        if (opts.headOcclusion && category.indexOf("contact") === -1) {
            occluderBucket = createMeshBucket([0, 0, 0], 1.0, 1.0);
            var hX = centerOffsetX + rx * 0.92;
            var hY = 1.45;
            var hZf = totalFrontCenterZ - 0.14;
            var hZb = totalFrontCenterZ - 3.10;
            var p000 = [-hX, -hY, hZb], p100 = [hX, -hY, hZb], p110 = [hX, hY, hZb], p010 = [-hX, hY, hZb];
            var p001 = [-hX, -hY, hZf], p101 = [hX, -hY, hZf], p111 = [hX, hY, hZf], p011 = [-hX, hY, hZf];
            pushQuad(occluderBucket, p001, p101, p111, p011);
            pushQuad(occluderBucket, p100, p000, p010, p110);
            pushQuad(occluderBucket, p000, p001, p011, p010);
            pushQuad(occluderBucket, p101, p100, p110, p111);
            pushQuad(occluderBucket, p011, p111, p110, p010);
            pushQuad(occluderBucket, p000, p100, p101, p001);
            occluderBucket.posBuf = gl.createBuffer();
            gl.bindBuffer(gl.ARRAY_BUFFER, occluderBucket.posBuf);
            gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(occluderBucket.positions), gl.STATIC_DRAW);
            occluderBucket.normBuf = gl.createBuffer();
            gl.bindBuffer(gl.ARRAY_BUFFER, occluderBucket.normBuf);
            gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(occluderBucket.normals), gl.STATIC_DRAW);
            occluderBucket.count = occluderBucket.positions.length / 3;
        }

        buckets.forEach(function (b) {
            b.posBuf = gl.createBuffer();
            gl.bindBuffer(gl.ARRAY_BUFFER, b.posBuf);
            gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(b.positions), gl.STATIC_DRAW);

            b.normBuf = gl.createBuffer();
            gl.bindBuffer(gl.ARRAY_BUFFER, b.normBuf);
            gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(b.normals), gl.STATIC_DRAW);
            b.count = b.positions.length / 3;
        });

        function renderBucket(b) {
            gl.bindBuffer(gl.ARRAY_BUFFER, b.posBuf);
            gl.enableVertexAttribArray(aPosLoc);
            gl.vertexAttribPointer(aPosLoc, 3, gl.FLOAT, false, 0, 0);

            gl.bindBuffer(gl.ARRAY_BUFFER, b.normBuf);
            gl.enableVertexAttribArray(aNormLoc);
            gl.vertexAttribPointer(aNormLoc, 3, gl.FLOAT, false, 0, 0);

            gl.uniform3f(uColorLoc, b.color[0], b.color[1], b.color[2]);
            gl.uniform1f(uAlphaLoc, b.alpha);
            gl.uniform1f(uShininessLoc, b.shininess);
            gl.drawArrays(gl.TRIANGLES, 0, b.count);
        }

        function resize(targetW, targetH) {
            var dpr = Math.min(window.devicePixelRatio || 1, 2);
            var w = targetW || canvas.clientWidth || 560;
            var h = targetH || canvas.clientHeight || 360;
            if (canvas.width !== Math.round(w * dpr) || canvas.height !== Math.round(h * dpr)) {
                canvas.width = Math.round(w * dpr);
                canvas.height = Math.round(h * dpr);
            }
            gl.viewport(0, 0, canvas.width, canvas.height);
        }

        function draw(transform) {
            transform = transform || {};
            resize();
            gl.clearColor(0, 0, 0, 0);
            gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
            gl.enable(gl.DEPTH_TEST);

            var yaw = (transform.yaw || 0) * Math.PI / 180;
            var pitch = (transform.pitch || 0) * Math.PI / 180;
            var roll = (transform.roll || 0) * Math.PI / 180;
            var camDist = transform.camDist || 5.4;
            var offsetX = transform.offsetX || 0;
            var offsetY = transform.offsetY || 0;
            var scale = transform.scale || 1;
            var pivotZ = transform.pivotZ || 0;

            var aspect = (canvas.width || 1) / (canvas.height || 1);
            var proj = matPerspective((36 * Math.PI) / 180, aspect, 0.1, 40.0);
            var view = matTranslate(offsetX, offsetY + 0.02, -camDist);

            // Rotate cleanly around skull center (pivotZ) when wearing in Camera Try-On
            var localRot = matMul(matRotateZ(roll), matMul(matRotateX(pitch), matRotateY(yaw)));
            var pivoted = pivotZ !== 0
                ? matMul(matTranslate(0, 0, pivotZ * scale), matMul(localRot, matTranslate(0, 0, -pivotZ * scale)))
                : localRot;
            var model = matMul(pivoted, matScale(scale));
            var mvp = matMul(proj, matMul(view, model));

            gl.useProgram(prog);
            gl.uniformMatrix4fv(uMvpLoc, false, mvp);
            gl.uniformMatrix4fv(uModelLoc, false, model);
            gl.uniform3f(uCamPosLoc, -offsetX, -offsetY + 0.02, camDist);

            // Pass 0: Depth-only Head Occluder hides far temple & inner sticks while showing near temple arm
            var rawYawDeg = Math.abs((((transform.yaw || 0) % 360) + 540) % 360 - 180);
            if (occluderBucket && transform.useHeadMask !== false && rawYawDeg <= 78) {
                gl.disable(gl.BLEND);
                gl.depthMask(true);
                gl.colorMask(false, false, false, false);
                renderBucket(occluderBucket);
                gl.colorMask(true, true, true, true);
            }

            gl.disable(gl.BLEND);
            gl.depthMask(true);
            for (var i = 0; i < buckets.length; i++) {
                if (buckets[i].alpha >= 0.99 && buckets[i].count > 0) {
                    renderBucket(buckets[i]);
                }
            }

            gl.enable(gl.BLEND);
            gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
            gl.depthMask(false);
            for (var j = 0; j < buckets.length; j++) {
                if (buckets[j].alpha < 0.99 && buckets[j].count > 0) {
                    renderBucket(buckets[j]);
                }
            }
            gl.depthMask(true);
        }

        function clear() {
            resize();
            gl.clearColor(0, 0, 0, 0);
            gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
        }

        var worldFrameWidth = category.indexOf("contact") !== -1
            ? 1.5
            : 2.0 * (((bridgeMm * 0.5) * unitScale) + ((lensMm * 0.5) * unitScale) * 2.06 + 0.08);

        return { draw: draw, clear: clear, resize: resize, worldWidth: worldFrameWidth };
    }

    window.OpticalStop3DRenderer = createEyewear3DRenderer;

    // Bind Product Detail 3D Studio Stage
    var canvas = document.getElementById("os-3d-canvas");
    var stage = document.getElementById("os-3d-stage");
    var statusBadge = document.getElementById("os-3d-badge");
    var fallbackEl = document.getElementById("os-3d-fallback");
    var zoomSlider = document.getElementById("os-3d-zoom");
    var spinBtn = document.getElementById("os-3d-spin-btn");
    var resetBtn = document.getElementById("os-3d-reset-btn");
    var presetBtns = document.querySelectorAll("[data-os-cam]");

    if (!canvas || !stage) {
        return;
    }

    var ds = stage.dataset || {};
    var renderer = createEyewear3DRenderer(canvas, {
        shape: ds.shape,
        material: ds.material,
        color: ds.color,
        rim: ds.rim,
        category: ds.category,
        lensMm: ds.lensMm,
        bridgeMm: ds.bridgeMm,
        templeMm: ds.templeMm
    });

    if (!renderer) {
        canvas.hidden = true;
        if (fallbackEl) fallbackEl.hidden = false;
        return;
    }

    var yaw = 24;
    var pitch = 12;
    var camDist = 5.4;
    var autoOrbit = true;
    var dragging = false;
    var lastX = 0, lastY = 0;

    function updateBadge() {
        var normYaw = Math.round(((yaw % 360) + 360) % 360);
        if (statusBadge) {
            statusBadge.textContent = "Interactive 3D Studio \u2022 Yaw " + normYaw + "\u00B0 \u2022 Pitch " + Math.round(pitch) + "\u00B0";
        }
    }

    var lastTs = null;
    function tick(ts) {
        if (lastTs !== null && autoOrbit && !dragging) {
            var dt = Math.min(50, ts - lastTs);
            yaw = (yaw + dt * 0.032) % 360;
            updateBadge();
        }
        lastTs = ts;
        renderer.draw({ yaw: yaw, pitch: pitch, camDist: camDist });
        requestAnimationFrame(tick);
    }

    function startDrag(x, y) {
        dragging = true;
        autoOrbit = false;
        if (spinBtn) {
            spinBtn.textContent = "Auto-Orbit 3D";
            spinBtn.classList.remove("is-spinning");
        }
        lastX = x;
        lastY = y;
        stage.classList.add("is-dragging");
    }

    function moveDrag(x, y) {
        if (!dragging) return;
        yaw += (x - lastX) * 0.55;
        pitch = Math.max(-75, Math.min(75, pitch + (y - lastY) * 0.45));
        lastX = x;
        lastY = y;
        updateBadge();
    }

    function endDrag() {
        if (!dragging) return;
        dragging = false;
        stage.classList.remove("is-dragging");
    }

    canvas.addEventListener("mousedown", function (e) { startDrag(e.clientX, e.clientY); });
    window.addEventListener("mousemove", function (e) { moveDrag(e.clientX, e.clientY); });
    window.addEventListener("mouseup", endDrag);

    canvas.addEventListener("touchstart", function (e) {
        if (e.touches && e.touches.length > 0) startDrag(e.touches[0].clientX, e.touches[0].clientY);
    }, { passive: true });
    canvas.addEventListener("touchmove", function (e) {
        if (e.touches && e.touches.length > 0) moveDrag(e.touches[0].clientX, e.touches[0].clientY);
    }, { passive: true });
    window.addEventListener("touchend", endDrag);

    canvas.addEventListener("wheel", function (e) {
        e.preventDefault();
        camDist = Math.max(3.2, Math.min(8.5, camDist + e.deltaY * 0.004));
        if (zoomSlider) zoomSlider.value = String(camDist.toFixed(1));
    }, { passive: false });

    if (zoomSlider) {
        zoomSlider.addEventListener("input", function () {
            camDist = parseFloat(zoomSlider.value) || 5.4;
        });
    }

    if (spinBtn) {
        spinBtn.addEventListener("click", function () {
            autoOrbit = !autoOrbit;
            spinBtn.textContent = autoOrbit ? "Pause Orbit" : "Auto-Orbit 3D";
            spinBtn.classList.toggle("is-spinning", autoOrbit);
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener("click", function () {
            autoOrbit = false;
            yaw = 24;
            pitch = 12;
            camDist = 5.4;
            if (zoomSlider) zoomSlider.value = "5.4";
            if (spinBtn) {
                spinBtn.textContent = "Auto-Orbit 3D";
                spinBtn.classList.remove("is-spinning");
            }
            updateBadge();
        });
    }

    for (var p = 0; p < presetBtns.length; p++) {
        presetBtns[p].addEventListener("click", function () {
            autoOrbit = false;
            if (spinBtn) {
                spinBtn.textContent = "Auto-Orbit 3D";
                spinBtn.classList.remove("is-spinning");
            }
            yaw = parseFloat(this.getAttribute("data-os-yaw") || "0");
            pitch = parseFloat(this.getAttribute("data-os-pitch") || "0");
            updateBadge();
        });
    }

    updateBadge();
    requestAnimationFrame(tick);
})();
