/**
 * Kantor3D Studio Kit (`window.Kantor3D`)
 * Pre-injected alongside `window.THREE` by `render_html_to_mp4.mjs`.
 * Eliminates common first-pass 3D bugs across all AI models (Carbon High down to Flash):
 * - Auto-fitted high-DPI 3D/2D labels (never crops text left/right, exact aspect ratio)
 * - Procedural 6-softbox PMREM Studio HDRI + 3-point rim lighting (metals never turn pitch-black)
 * - Front-cutaway Z-plane helper (internal follicles/vessels/pipes never hide behind opaque blocks)
 * - Smoothstep curve cutaway & safe-zone vertical framing (never collides with middle fact chips)
 */
(function () {
  if (typeof window === 'undefined' || window.Kantor3D) return;

  function smoothstep(e0, e1, x) {
    var t = Math.max(0, Math.min(1, (x - e0) / Math.max(0.0001, e1 - e0)));
    return t * t * (3 - 2 * t);
  }

  var _cachedSkinBump = null;
  function getSkinMicroBump() {
    if (_cachedSkinBump) return _cachedSkinBump;
    var THREE = window.THREE;
    var c = document.createElement('canvas');
    c.width = 256;
    c.height = 256;
    var ctx = c.getContext('2d');
    ctx.fillStyle = '#808080';
    ctx.fillRect(0, 0, 256, 256);
    for (var i = 0; i < 2400; i++) {
      var x = (i * 73) % 256;
      var y = (i * 137) % 256;
      var v = 112 + ((i * 29) % 34);
      ctx.fillStyle = 'rgb(' + v + ',' + v + ',' + v + ')';
      ctx.fillRect(x, y, 2, 2);
    }
    var tex = new THREE.CanvasTexture(c);
    tex.wrapS = THREE.RepeatWrapping;
    tex.wrapT = THREE.RepeatWrapping;
    tex.repeat.set(6, 6);
    _cachedSkinBump = tex;
    return tex;
  }

  function createStudioEnv(renderer) {
    var THREE = window.THREE;
    if (!THREE || !renderer || typeof THREE.PMREMGenerator !== 'function') return null;
    try {
      var pmrem = new THREE.PMREMGenerator(renderer);
      var envScene = new THREE.Scene();
      envScene.background = new THREE.Color(0x0b1522);
      function panel(col, mult, w, h, x, y, z, rx, ry) {
        var m = new THREE.Mesh(
          new THREE.PlaneGeometry(w, h),
          new THREE.MeshBasicMaterial({ color: new THREE.Color(col).multiplyScalar(mult), side: THREE.DoubleSide })
        );
        m.position.set(x, y, z);
        m.rotation.set(rx || 0, ry || 0, 0);
        envScene.add(m);
      }
      // Balanced softbox HDRI: crisp specular reflections WITHOUT washing out top caps or creases
      panel(0xfffbeb, 1.35, 10, 10, 4, 10.5, 4, Math.PI / 2, 0);
      panel(0x7dd3fc, 1.45, 9, 12, -11, 4, 2, 0, Math.PI / 2);
      panel(0xfde68a, 1.30, 9, 11, 11, 4.5, 3, 0, -Math.PI / 2);
      panel(0x2dd4bf, 1.15, 11, 7, 0, 3, -11, 0, 0);
      panel(0x1e293b, 0.55, 14, 14, 0, -10, 0, -Math.PI / 2, 0);
      var tex = pmrem.fromScene(envScene, 0.04).texture;
      pmrem.dispose();
      return tex;
    } catch (e) {
      return null;
    }
  }

  function setupStudioLighting(scene, renderer, opts) {
    var THREE = window.THREE;
    if (!THREE || !scene) return;
    var o = opts || {};
    if (renderer) {
      renderer.shadowMap.enabled = true;
      if (THREE.PCFShadowMap !== undefined) renderer.shadowMap.type = THREE.PCFShadowMap;
      if (THREE.ACESFilmicToneMapping !== undefined) {
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = o.exposure !== undefined ? o.exposure : 1.06;
      }
    }
    var env = createStudioEnv(renderer);
    if (env) {
      scene.environment = env;
      if ('environmentIntensity' in scene) scene.environmentIntensity = 0.62;
    }

    // Cinema 3-point chiaroscuro lighting: strong side-top key + cool/warm back rims + subtle fill for deep 3D form
    var hemi = new THREE.HemisphereLight(o.skyColor || 0xdbeafe, o.groundColor || 0x091322, o.hemiIntensity || 0.58);
    var key = new THREE.DirectionalLight(0xfff5ea, o.keyIntensity || 2.05);
    key.position.set(5.4, 6.8, 6.2);
    key.castShadow = true;
    if (key.shadow) {
      key.shadow.mapSize.width = 1024;
      key.shadow.mapSize.height = 1024;
      key.shadow.bias = -0.0006;
    }
    var leftRim = new THREE.DirectionalLight(o.rimColorLeft || 0x38bdf8, o.rimIntensity || 1.35);
    leftRim.position.set(-6.2, 3.4, -3.6);
    var rightRim = new THREE.DirectionalLight(o.rimColorRight || 0xfbbf24, 0.92);
    rightRim.position.set(5.6, 2.2, -4.8);
    var frontFill = new THREE.DirectionalLight(0xe2e8f0, 0.42);
    frontFill.position.set(-2.2, -1.5, 7.5);
    scene.add(hemi, key, leftRim, rightRim, frontFill);
    return { hemi: hemi, key: key, leftRim: leftRim, rightRim: rightRim, frontFill: frontFill };
  }

  function satinMetal(colorHex, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    return new THREE.MeshPhysicalMaterial({
      color: colorHex !== undefined ? colorHex : 0x94a3b8,
      metalness: o.metalness !== undefined ? o.metalness : 0.78,
      roughness: o.roughness !== undefined ? o.roughness : 0.22,
      clearcoat: o.clearcoat !== undefined ? o.clearcoat : 0.60,
      clearcoatRoughness: 0.14,
      side: o.side !== undefined ? o.side : THREE.DoubleSide
    });
  }

  function skinMaterial(opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var isTrans = Boolean(o.xray || o.transparent) || (typeof o.opacity === 'number' && o.opacity < 0.99);
    if (typeof THREE.MeshPhysicalMaterial === 'function') {
      if (isTrans) {
        return new THREE.MeshPhysicalMaterial({
          color: o.color !== undefined ? o.color : 0xeab89c,
          emissive: o.emissive !== undefined ? o.emissive : 0x3b170e,
          emissiveIntensity: o.emissiveIntensity !== undefined ? o.emissiveIntensity : 0.10,
          roughness: o.roughness !== undefined ? o.roughness : 0.30,
          metalness: 0.01,
          clearcoat: 0.22,
          sheen: 0.35,
          sheenColor: new THREE.Color(0xffcbb2),
          transparent: true,
          opacity: typeof o.opacity === 'number' ? o.opacity : 0.44,
          depthWrite: false
        });
      }
      return new THREE.MeshPhysicalMaterial({
        color: o.color !== undefined ? o.color : 0xe2af90,
        emissive: o.emissive !== undefined ? o.emissive : 0x2c1109,
        emissiveIntensity: o.emissiveIntensity !== undefined ? o.emissiveIntensity : 0.06,
        roughness: o.roughness !== undefined ? o.roughness : 0.46,
        metalness: 0.01,
        sheen: 0.42,
        sheenRoughness: 0.55,
        sheenColor: new THREE.Color(0xffbfa0),
        clearcoat: 0.06,
        clearcoatRoughness: 0.45,
        bumpMap: getSkinMicroBump(),
        bumpScale: 0.0045,
        side: o.side !== undefined ? o.side : THREE.DoubleSide
      });
    }
    return new THREE.MeshStandardMaterial({
      color: o.color !== undefined ? o.color : 0xe2af90,
      roughness: 0.46,
      metalness: 0.02,
      transparent: isTrans,
      opacity: isTrans ? 0.44 : 1.0,
      depthWrite: !isTrans
    });
  }

  function softPropMaterial(colorHex, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var c = new THREE.Color(colorHex !== undefined ? colorHex : 0x7c8ea6);
    var hsl = { h: 0, s: 0, l: 0 };
    c.getHSL(hsl);
    if (hsl.l < 0.26) {
      c.setHSL(hsl.h, Math.min(0.40, hsl.s), 0.32);
    } else if (hsl.l > 0.90) {
      c.setHSL(hsl.h, hsl.s, 0.84);
    }
    return new THREE.MeshPhysicalMaterial({
      color: c,
      roughness: o.roughness !== undefined ? o.roughness : 0.52,
      metalness: o.metalness !== undefined ? o.metalness : 0.04,
      sheen: o.sheen !== undefined ? o.sheen : 0.25,
      sheenRoughness: 0.65,
      side: o.side !== undefined ? o.side : THREE.DoubleSide
    });
  }

  function fabricKnitMaterial(colorHex, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var baseCol = new THREE.Color(colorHex !== undefined ? colorHex : 0x2563eb);
    var hsl = { h: 0, s: 0, l: 0 };
    baseCol.getHSL(hsl);
    // Prevent fabric/socks/sleeves from blending into warm beige human skin (hue 0.04..0.11, sat 0.2..0.65, l 0.55..0.85)
    if (!o.allowSkinBeige && hsl.h >= 0.03 && hsl.h <= 0.12 && hsl.l >= 0.52 && hsl.l <= 0.88) {
      baseCol.setHex(0x3b5998);
      baseCol.getHSL(hsl);
    }
    var c = document.createElement('canvas');
    c.width = 512;
    c.height = 512;
    var ctx = c.getContext('2d');
    var lightHex = '#' + baseCol.clone().offsetHSL(0, 0, 0.08).getHexString();
    var darkHex = '#' + baseCol.clone().offsetHSL(0, 0.03, -0.11).getHexString();
    var stitchHex = '#' + baseCol.clone().offsetHSL(0, 0.04, -0.18).getHexString();
    ctx.fillStyle = '#' + baseCol.getHexString();
    ctx.fillRect(0, 0, 512, 512);
    for (var x = 0; x < 512; x += 12) {
      ctx.fillStyle = (x % 24 === 0) ? lightHex : darkHex;
      ctx.fillRect(x, 0, 6, 512);
    }
    ctx.strokeStyle = stitchHex;
    ctx.lineWidth = 2.0;
    for (var y = 0; y < 512; y += 12) {
      ctx.beginPath();
      for (var vx = 0; vx < 512; vx += 12) {
        ctx.moveTo(vx, y);
        ctx.lineTo(vx + 6, y + 5);
        ctx.lineTo(vx + 12, y);
      }
      ctx.stroke();
    }
    var tex = new THREE.CanvasTexture(c);
    tex.wrapS = THREE.RepeatWrapping;
    tex.wrapT = THREE.RepeatWrapping;
    tex.repeat.set(o.repeatX || 4, o.repeatY || 5);
    return new THREE.MeshPhysicalMaterial({
      map: tex,
      bumpMap: tex,
      bumpScale: o.bumpScale !== undefined ? o.bumpScale : 0.022,
      roughness: o.roughness !== undefined ? o.roughness : 0.68,
      metalness: 0.02,
      sheen: 0.72,
      sheenRoughness: 0.50,
      sheenColor: baseCol.clone().offsetHSL(0, -0.1, 0.22),
      side: o.side !== undefined ? o.side : THREE.DoubleSide
    });
  }

  function leatherMaterial(colorHex, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var baseCol = new THREE.Color(colorHex !== undefined ? colorHex : 0x6b3e2e);
    var c = document.createElement('canvas');
    c.width = 256;
    c.height = 256;
    var ctx = c.getContext('2d');
    ctx.fillStyle = '#808080';
    ctx.fillRect(0, 0, 256, 256);
    for (var i = 0; i < 1800; i++) {
      var px = (i * 53 + (i % 7) * 11) % 256;
      var py = (i * 97 + (i % 5) * 17) % 256;
      var shade = 100 + ((i * 41) % 56);
      ctx.fillStyle = 'rgb(' + shade + ',' + shade + ',' + shade + ')';
      ctx.beginPath();
      ctx.arc(px, py, 2.2 + (i % 2), 0, Math.PI * 2);
      ctx.fill();
    }
    var bump = new THREE.CanvasTexture(c);
    bump.wrapS = THREE.RepeatWrapping;
    bump.wrapT = THREE.RepeatWrapping;
    bump.repeat.set(o.repeatX || 5, o.repeatY || 5);
    return new THREE.MeshPhysicalMaterial({
      color: baseCol,
      bumpMap: bump,
      bumpScale: o.bumpScale !== undefined ? o.bumpScale : 0.014,
      roughness: o.roughness !== undefined ? o.roughness : 0.34,
      metalness: 0.06,
      clearcoat: o.clearcoat !== undefined ? o.clearcoat : 0.34,
      clearcoatRoughness: 0.28,
      sheen: 0.20,
      side: o.side !== undefined ? o.side : THREE.DoubleSide
    });
  }

  function woodMaterial(colorHex, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var baseCol = new THREE.Color(colorHex !== undefined ? colorHex : 0x8b5a3c);
    var c = document.createElement('canvas');
    c.width = 512;
    c.height = 512;
    var ctx = c.getContext('2d');
    ctx.fillStyle = '#' + baseCol.getHexString();
    ctx.fillRect(0, 0, 512, 512);
    var darkGrain = '#' + baseCol.clone().offsetHSL(0, 0.03, -0.09).getHexString();
    var lightGrain = '#' + baseCol.clone().offsetHSL(0, -0.02, 0.06).getHexString();
    for (var y = 0; y < 512; y += 4) {
      ctx.strokeStyle = (y % 12 === 0) ? darkGrain : lightGrain;
      ctx.globalAlpha = 0.32;
      ctx.lineWidth = 1.6 + (y % 3);
      ctx.beginPath();
      for (var x = 0; x <= 512; x += 32) {
        var wy = y + Math.sin(x * 0.025 + y * 0.04) * 5;
        if (x === 0) ctx.moveTo(x, wy);
        else ctx.lineTo(x, wy);
      }
      ctx.stroke();
    }
    var tex = new THREE.CanvasTexture(c);
    tex.wrapS = THREE.RepeatWrapping;
    tex.wrapT = THREE.RepeatWrapping;
    tex.repeat.set(2, 2);
    return new THREE.MeshPhysicalMaterial({
      map: tex,
      bumpMap: tex,
      bumpScale: 0.008,
      roughness: o.roughness !== undefined ? o.roughness : 0.42,
      metalness: 0.04,
      clearcoat: 0.22,
      clearcoatRoughness: 0.32,
      side: o.side !== undefined ? o.side : THREE.DoubleSide
    });
  }

  function anatomicalCutCap(rx, rz, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var g = new THREE.Group();
    var sx = rx || 0.28;
    var sz = rz || sx;
    var skinDisc = new THREE.Mesh(
      new THREE.CylinderGeometry(1, 1, 0.024, 36),
      new THREE.MeshStandardMaterial({ color: 0xd99b78, roughness: 0.52 })
    );
    skinDisc.scale.set(sx, 1, sz);
    var fatDisc = new THREE.Mesh(
      new THREE.CylinderGeometry(1, 1, 0.028, 36),
      new THREE.MeshStandardMaterial({ color: 0xf6d28b, roughness: 0.48 })
    );
    fatDisc.scale.set(sx * 0.90, 1, sz * 0.90);
    fatDisc.position.y = 0.003;
    var muscleDisc = new THREE.Mesh(
      new THREE.CylinderGeometry(1, 1, 0.032, 36),
      new THREE.MeshStandardMaterial({ color: o.muscleColor || 0xb83b48, roughness: 0.44 })
    );
    muscleDisc.scale.set(sx * 0.77, 1, sz * 0.77);
    muscleDisc.position.y = 0.006;
    var boneDisc = new THREE.Mesh(
      new THREE.CylinderGeometry(1, 1, 0.036, 28),
      new THREE.MeshStandardMaterial({ color: 0xf5efe6, roughness: 0.36 })
    );
    boneDisc.scale.set(sx * 0.28, 1, sz * 0.28);
    boneDisc.position.set(sx * 0.12, 0.009, sz * 0.10);
    g.add(skinDisc, fatDisc, muscleDisc, boneDisc);
    return g;
  }

  function studioPedestal(radius, opts) {
    var THREE = window.THREE;
    var isObj = radius && typeof radius === 'object';
    var o = isObj ? radius : (opts || {});
    var r = Number(isObj ? (radius.radius || 0.78) : (radius || 0.78));
    var h = o.height || 0.11;
    var grp = new THREE.Group();
    var base = new THREE.Mesh(
      new THREE.CylinderGeometry(r * 0.96, r * 1.04, h, 48),
      new THREE.MeshPhysicalMaterial({
        color: o.color !== undefined ? o.color : 0x1e2f45,
        roughness: 0.36,
        metalness: 0.22,
        clearcoat: 0.35
      })
    );
    base.receiveShadow = true;
    var topPlate = new THREE.Mesh(
      new THREE.CylinderGeometry(r * 0.90, r * 0.92, 0.022, 48),
      new THREE.MeshPhysicalMaterial({
        color: o.topColor !== undefined ? o.topColor : 0x2c425e,
        roughness: 0.28,
        metalness: 0.18
      })
    );
    topPlate.position.y = h * 0.5 + 0.01;
    topPlate.receiveShadow = true;
    var rim = new THREE.Mesh(
      new THREE.TorusGeometry(r * 0.93, 0.014, 14, 56),
      satinMetal(o.rimColor !== undefined ? o.rimColor : 0x38bdf8)
    );
    rim.rotation.x = Math.PI * 0.5;
    rim.position.y = h * 0.5 + 0.012;
    grp.add(base, topPlate, rim);
    return grp;
  }

  function organTissueMaterial(colorHex, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var baseCol = new THREE.Color(colorHex !== undefined ? colorHex : 0xb83b48);
    var c = document.createElement('canvas');
    c.width = 256;
    c.height = 256;
    var ctx = c.getContext('2d');
    ctx.fillStyle = '#' + baseCol.getHexString();
    ctx.fillRect(0, 0, 256, 256);
    var lightCell = '#' + baseCol.clone().offsetHSL(0.01, 0.04, 0.08).getHexString();
    var darkVein = '#' + baseCol.clone().offsetHSL(-0.01, 0.06, -0.10).getHexString();
    for (var i = 0; i < 420; i++) {
      var cx = (i * 67 + (i % 9) * 13) % 256;
      var cy = (i * 109 + (i % 7) * 19) % 256;
      ctx.fillStyle = (i % 3 === 0) ? darkVein : lightCell;
      ctx.globalAlpha = 0.22;
      ctx.beginPath();
      ctx.arc(cx, cy, 3 + (i % 5), 0, Math.PI * 2);
      ctx.fill();
    }
    ctx.strokeStyle = darkVein;
    ctx.globalAlpha = 0.28;
    ctx.lineWidth = 1.3;
    for (var v = 0; v < 28; v++) {
      ctx.beginPath();
      var sx = (v * 43) % 256;
      var sy = (v * 89) % 256;
      ctx.moveTo(sx, sy);
      ctx.bezierCurveTo(sx + 22, sy - 16, sx + 44, sy + 20, sx + 68, sy - 6);
      ctx.stroke();
    }
    var tex = new THREE.CanvasTexture(c);
    tex.wrapS = THREE.RepeatWrapping;
    tex.wrapT = THREE.RepeatWrapping;
    tex.repeat.set(o.repeatX || 3, o.repeatY || 3);
    return new THREE.MeshPhysicalMaterial({
      map: tex,
      bumpMap: tex,
      bumpScale: o.bumpScale !== undefined ? o.bumpScale : 0.016,
      roughness: o.roughness !== undefined ? o.roughness : 0.30,
      metalness: 0.02,
      clearcoat: o.clearcoat !== undefined ? o.clearcoat : 0.64,
      clearcoatRoughness: 0.16,
      sheen: 0.35,
      sheenColor: baseCol.clone().offsetHSL(0, -0.1, 0.25),
      transparent: Boolean(o.transparent),
      opacity: typeof o.opacity === 'number' ? o.opacity : 1.0,
      depthWrite: !o.transparent,
      side: o.side !== undefined ? o.side : (o.transparent ? THREE.FrontSide : THREE.DoubleSide)
    });
  }

  function glassLiquidMaterial(colorHex, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var col = new THREE.Color(colorHex !== undefined ? colorHex : 0xbae6fd);
    return new THREE.MeshPhysicalMaterial({
      color: col,
      roughness: o.roughness !== undefined ? o.roughness : 0.08,
      metalness: o.metalness !== undefined ? o.metalness : 0.05,
      clearcoat: 0.95,
      clearcoatRoughness: 0.06,
      transparent: true,
      opacity: o.opacity !== undefined ? o.opacity : 0.38,
      depthWrite: Boolean(o.depthWrite)
    });
  }

  function ceramicTileMaterial(colorHex, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var tileCol = new THREE.Color(colorHex !== undefined ? colorHex : 0xe2e8f0);
    var groutCol = new THREE.Color(o.groutColor !== undefined ? o.groutColor : 0x94a3b8);
    var c = document.createElement('canvas');
    c.width = 512;
    c.height = 512;
    var ctx = c.getContext('2d');
    ctx.fillStyle = '#' + tileCol.getHexString();
    ctx.fillRect(0, 0, 512, 512);
    ctx.strokeStyle = '#' + groutCol.getHexString();
    ctx.lineWidth = o.groutWidth || 6;
    var step = 128;
    for (var g = 0; g <= 512; g += step) {
      ctx.beginPath();
      ctx.moveTo(g, 0);
      ctx.lineTo(g, 512);
      ctx.stroke();
      ctx.beginPath();
      ctx.moveTo(0, g);
      ctx.lineTo(512, g);
      ctx.stroke();
    }
    var tex = new THREE.CanvasTexture(c);
    tex.wrapS = THREE.RepeatWrapping;
    tex.wrapT = THREE.RepeatWrapping;
    tex.repeat.set(o.repeatX || 2, o.repeatY || 2);
    return new THREE.MeshPhysicalMaterial({
      map: tex,
      bumpMap: tex,
      bumpScale: 0.012,
      roughness: o.roughness !== undefined ? o.roughness : 0.20,
      metalness: 0.04,
      clearcoat: 0.55,
      clearcoatRoughness: 0.14,
      side: o.side !== undefined ? o.side : THREE.DoubleSide
    });
  }

  function resolveMiddleBadgeVariant(o, labelText) {
    var hud = (typeof window !== 'undefined' && window.__KANTOR_HUD__) || {};
    var styleAndGenre = (
      String(o.styleKey || hud.style_key || '') + ' ' +
      String(o.genre || hud.genre || '') + ' ' +
      String(o.themeAccent || hud.theme_accent || '')
    ).toLowerCase();
    var subStyle = String(hud.subtitle_style || '').toLowerCase();
    var lblLow = String(labelText || '').toLowerCase();
    var isWarn = /\b(bahaya|nyeri|perih|terjepit|kesemutan|kebas|pengap|rusak|bocor|mampet|melukai|lecet)\b/.test(lblLow);
    var isGood = /\b(aman|lega|pulih|bersih|sejuk|nyaman|tuntas|bebas|empuk|lurus)\b/.test(lblLow);

    var fontStack = '"KantorRounded", "SF Pro Rounded", "Arial Rounded MT Bold", "Avenir Next", sans-serif';
    if (/3d_luxury|luxury_dark|emas|spotlight/.test(styleAndGenre) || subStyle === 'glass_frosted') {
      return {
        bg: 'rgba(12, 11, 18, 0.94)',
        border: 'rgba(251, 191, 36, 0.90)',
        hl: '#FDE68A',
        text: '#FFFBEB',
        font: '"Optima", "Avenir Next", "Palatino", serif'
      };
    }
    if (/clay|lempung|paper|pastel/.test(styleAndGenre) || subStyle === 'editorial_paper') {
      return {
        bg: 'rgba(255, 251, 235, 0.95)',
        border: 'rgba(244, 63, 94, 0.72)',
        hl: '#BE123C',
        text: '#1E293B',
        font: fontStack
      };
    }
    if (/precision|blueprint|terminal/.test(styleAndGenre) || subStyle === 'neon_cyber') {
      return {
        bg: 'rgba(9, 22, 40, 0.93)',
        border: isWarn ? 'rgba(251, 113, 133, 0.88)' : 'rgba(56, 189, 248, 0.88)',
        hl: isWarn ? '#FDA4AF' : '#38BDF8',
        text: '#F8FAFC',
        font: '"DIN Alternate", "Futura", "Avenir Next", sans-serif'
      };
    }
    if (/panelverse|voxel|komik|cyber|game/.test(styleAndGenre) || subStyle === 'tiktok_pop') {
      return {
        bg: 'rgba(19, 16, 46, 0.93)',
        border: 'rgba(168, 85, 247, 0.88)',
        hl: '#FACC15',
        text: '#FFFFFF',
        font: '"Avenir Next", "Futura", ' + fontStack
      };
    }
    if (/horror|horor|misteri|cinestory|rose|crimson/.test(styleAndGenre)) {
      return {
        bg: 'rgba(28, 10, 18, 0.93)',
        border: 'rgba(244, 63, 94, 0.86)',
        hl: '#FDA4AF',
        text: '#FFF1F2',
        font: '"Optima", "Avenir Next", serif'
      };
    }
    if (/cek_rumah|masalah_rumah|rumah|bongkar|amber|teknik|arsitek/.test(styleAndGenre)) {
      return {
        bg: 'rgba(12, 22, 38, 0.92)',
        border: isWarn ? 'rgba(251, 113, 133, 0.86)' : (isGood ? 'rgba(52, 211, 153, 0.86)' : 'rgba(245, 158, 11, 0.88)'),
        hl: isWarn ? '#FDA4AF' : (isGood ? '#6EE7B7' : '#FBBF24'),
        text: '#F8FAFC',
        font: '"Avenir Next", "Futura", ' + fontStack
      };
    }
    if (/storybook|sejarah|character_flow|miniatur/.test(styleAndGenre)) {
      return {
        bg: 'rgba(30, 20, 14, 0.93)',
        border: 'rgba(245, 158, 11, 0.84)',
        hl: '#FCD34D',
        text: '#FEFCE8',
        font: '"Palatino", "Optima", serif'
      };
    }
    // Default: Sinyal Tubuh / Rounded Display + Context-Reactive Border & Accent
    return {
      bg: 'rgba(11, 24, 40, 0.92)',
      border: isWarn ? 'rgba(251, 113, 133, 0.86)' : (isGood ? 'rgba(52, 211, 153, 0.86)' : 'rgba(245, 158, 11, 0.86)'),
      hl: isWarn ? '#FDA4AF' : (isGood ? '#6EE7B7' : '#FBBF24'),
      text: '#FFFFFF',
      font: fontStack
    };
  }

  function makeScaleLabel(text, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var label = String(text || '').trim().replace(/\s+/g, ' ');
    var v = resolveMiddleBadgeVariant(o, label);

    // Exact clean capsule proportion approved by Bos Alwi (`KOMPRES SEJUK 10 MENIT`) + rich display font & accent color:
    // Pill height locked to ~74px on 1080x1920 (~35px bold crisp display text) regardless of camera.z!
    var ch = 180;
    var padY = 14;
    var pillH = ch - padY * 2;
    var fontFamily = o.fontFamily || v.font;
    var fontSize = 66;
    var sidePad = 56;
    var maxPillW = 1440;
    var minPillW = 500;

    var sepMatch = label.match(/^(.+?)\s*([•|·])\s*(.+)$/);
    var measureCanvas = document.createElement('canvas');
    var mCtx = measureCanvas.getContext('2d');
    mCtx.font = '800 ' + fontSize + 'px ' + fontFamily;
    while (mCtx.measureText(label).width + sidePad * 2 > maxPillW && fontSize > 34) {
      fontSize -= 2;
      mCtx.font = '800 ' + fontSize + 'px ' + fontFamily;
    }

    var textW = Math.ceil(mCtx.measureText(label).width);
    var pillW = Math.min(maxPillW, Math.max(minPillW, textW + sidePad * 2));
    var padX = 16;
    var cw = pillW + padX * 2;

    var canvas = document.createElement('canvas');
    canvas.width = cw;
    canvas.height = ch;
    var ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, cw, ch);

    var r = pillH * 0.5;
    ctx.fillStyle = o.bg || v.bg;
    ctx.strokeStyle = o.border || v.border;
    ctx.lineWidth = 5.5;
    ctx.beginPath();
    if (typeof ctx.roundRect === 'function') {
      ctx.roundRect(padX, padY, pillW, pillH, r);
    } else {
      ctx.rect(padX, padY, pillW, pillH);
    }
    ctx.fill();
    ctx.stroke();

    ctx.font = '800 ' + fontSize + 'px ' + fontFamily;
    ctx.textBaseline = 'middle';
    var cy = ch * 0.51;

    if (sepMatch) {
      var p1 = sepMatch[1].trim();
      var sep = ' • ';
      var p2 = sepMatch[3].trim();
      var w1 = ctx.measureText(p1).width;
      var wSep = ctx.measureText(sep).width;
      var w2 = ctx.measureText(p2).width;
      var startX = (cw - (w1 + wSep + w2)) * 0.5;
      ctx.textAlign = 'left';
      ctx.fillStyle = o.highlightColor || v.hl;
      ctx.fillText(p1, startX, cy);
      ctx.fillStyle = 'rgba(203, 213, 225, 0.75)';
      ctx.fillText(sep, startX + w1, cy);
      ctx.fillStyle = o.color || v.text;
      ctx.fillText(p2, startX + w1 + wSep, cy);
    } else {
      ctx.textAlign = 'center';
      ctx.fillStyle = o.color || v.text;
      ctx.fillText(label, cw * 0.5, cy);
    }

    var tex = new THREE.CanvasTexture(canvas);
    tex.minFilter = THREE.LinearFilter;
    tex.magFilter = THREE.LinearFilter;
    if ('colorSpace' in tex && THREE.SRGBColorSpace) tex.colorSpace = THREE.SRGBColorSpace;
    tex.needsUpdate = true;

    var aspect = cw / ch;
    var mat = new THREE.MeshBasicMaterial({ map: tex, transparent: true, depthTest: false, depthWrite: false, toneMapped: false });
    var mesh = new THREE.Mesh(new THREE.PlaneGeometry(aspect, 1), mat);
    mesh.renderOrder = 20;

    // Screen-pixel & safe-zone lock: guarantees identical ~88px pill height AND keeps the 3D pill strictly
    // inside the safe middle stage (always >=140px ABOVE bottom subtitle and below top header) at ANY camera movement!
    var _wp = new THREE.Vector3();
    var _ndc = new THREE.Vector3();
    var _camDir = new THREE.Vector3();
    var _diff = new THREE.Vector3();
    var _camQuat = new THREE.Quaternion();
    var _ws = new THREE.Vector3();
    var targetScreenCanvasPx = typeof o.screenHeightPx === 'number' ? o.screenHeightPx : 88;
    var minSafeNdcY = typeof o.minNdcY === 'number' ? o.minNdcY : -0.44; // y <= 1382px (always cleanly above subtitle!)
    var maxSafeNdcY = typeof o.maxNdcY === 'number' ? o.maxNdcY : 0.52;  // y >= 460px (always cleanly below top title!)
    var maxSafeNdcX = typeof o.maxNdcX === 'number' ? o.maxNdcX : 0.42;
    mesh.onBeforeRender = function (_renderer, _scene, cam) {
      if (!cam || !cam.isPerspectiveCamera) return;
      _wp.setFromMatrixPosition(mesh.matrixWorld);
      _ndc.copy(_wp).project(cam);
      if (isFinite(_ndc.x) && isFinite(_ndc.y) && isFinite(_ndc.z)) {
        var clampedX = Math.max(-maxSafeNdcX, Math.min(maxSafeNdcX, _ndc.x));
        var clampedY = Math.max(minSafeNdcY, Math.min(maxSafeNdcY, _ndc.y));
        if (clampedX !== _ndc.x || clampedY !== _ndc.y) {
          _ndc.x = clampedX;
          _ndc.y = clampedY;
          _ndc.z = Math.max(-0.9, Math.min(0.95, _ndc.z));
          _wp.copy(_ndc).unproject(cam);
        }
      }
      cam.getWorldQuaternion(_camQuat);
      _camDir.set(0, 0, -1).applyQuaternion(_camQuat);
      _diff.copy(_wp).sub(cam.position);
      var depth = Math.max(0.5, _diff.dot(_camDir));
      var fovRad = ((cam.fov || 40) * Math.PI) / 180;
      var visibleWorldH = 2 * depth * Math.tan(fovRad * 0.5);
      var worldH = visibleWorldH * (targetScreenCanvasPx / 1920);
      _ws.set(worldH, worldH, 1);
      mesh.matrixWorld.compose(_wp, _camQuat, _ws);
      mesh.modelViewMatrix.multiplyMatrices(cam.matrixWorldInverse, mesh.matrixWorld);
    };

    return mesh;
  }

  function placeOnCutawayFront(obj, blockDepth, extraZ) {
    if (obj && obj.position) {
      obj.position.z = (blockDepth || 1.2) * 0.5 + 0.045 + (extraZ || 0);
    }
    return obj;
  }

  function createAtmosphereParticles(scene, opts) {
    var THREE = window.THREE;
    if (!THREE || !scene) return null;
    var o = opts || {};
    var hud = (typeof window !== 'undefined' && window.__KANTOR_HUD__) || {};
    var styleKey = (String(o.preset || o.styleKey || hud.style_key || '') + ' ' + String(hud.genre || '')).toLowerCase();

    var palette = [0x38bdf8, 0x2dd4bf, 0xfde68a, 0xbae6fd];
    if (/luxury|emas|parfum|skincare/.test(styleKey)) {
      palette = [0xfde047, 0xf59e0b, 0xfffbeb, 0xfcd34d];
    } else if (/cek_rumah|rumah|bongkar|amber/.test(styleKey)) {
      palette = [0xfbbf24, 0xfde68a, 0x38bdf8, 0xe2e8f0];
    } else if (/clay|paper|pastel/.test(styleKey)) {
      palette = [0xfda4af, 0xfde68a, 0xa7f3d0, 0xbae6fd];
    } else if (/voxel|panelverse|cyber|precision|blueprint/.test(styleKey)) {
      palette = [0x22d3ee, 0xa855f7, 0xfacc15, 0x38bdf8];
    } else if (/horor|horror|mistis|cinestory/.test(styleKey)) {
      palette = [0xfb7185, 0xf43f5e, 0x94a3b8, 0xfecdd3];
    } else if (/sejarah|storybook/.test(styleKey)) {
      palette = [0xfbbf24, 0xfdba74, 0xfef3c7, 0xf59e0b];
    }

    // Soft radial bokeh sprite texture
    var sprCanvas = document.createElement('canvas');
    sprCanvas.width = 64;
    sprCanvas.height = 64;
    var sCtx = sprCanvas.getContext('2d');
    var g = sCtx.createRadialGradient(32, 32, 2, 32, 32, 30);
    g.addColorStop(0.0, 'rgba(255,255,255,1.0)');
    g.addColorStop(0.38, 'rgba(255,255,255,0.62)');
    g.addColorStop(1.0, 'rgba(255,255,255,0.0)');
    sCtx.fillStyle = g;
    sCtx.fillRect(0, 0, 64, 64);
    var sprTex = new THREE.CanvasTexture(sprCanvas);

    var count = o.count || 120;
    var geo = new THREE.BufferGeometry();
    var arr = new Float32Array(count * 3);
    var cols = new Float32Array(count * 3);
    var tmpCol = new THREE.Color();
    for (var i = 0; i < count; i++) {
      arr[i * 3] = ((i * 37) % 100) / 9.5 - 5.2;
      arr[i * 3 + 1] = ((i * 61) % 100) / 7.5 - 6.5;
      arr[i * 3 + 2] = -((i * 29) % 50) / 10.0 - 1.2;
      tmpCol.setHex(o.color !== undefined ? o.color : palette[i % palette.length]);
      cols[i * 3] = tmpCol.r;
      cols[i * 3 + 1] = tmpCol.g;
      cols[i * 3 + 2] = tmpCol.b;
    }
    geo.setAttribute('position', new THREE.BufferAttribute(arr, 3));
    geo.setAttribute('color', new THREE.BufferAttribute(cols, 3));
    var pts = new THREE.Points(geo, new THREE.PointsMaterial({
      map: sprTex,
      vertexColors: true,
      size: o.size || 0.11,
      transparent: true,
      depthWrite: false,
      opacity: o.opacity || 0.62
    }));
    scene.add(pts);
    return pts;
  }

  /**
   * Sculpt realistic 3D objects (shoes, organs, limbs-across-joints, squeezed ointment tubes, bottles, cushions, teeth)
   * from cross-section slices along a 3D spine — eliminates flat cookie-cutter ExtrudeGeometry bricks & stick joints!
   * Each slice: { x, y, z, rx, ry, ryTop, ryBottom, pinchX, offsetY }
   */
  function loftSlices(slices, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    if (!Array.isArray(slices) || slices.length < 2) {
      return new THREE.SphereGeometry(0.3, 24, 18);
    }
    var segU = o.tubularSegments || 56;
    var segV = o.radialSegments || 36;

    var spinePts = slices.map(function (s) {
      return new THREE.Vector3(s.x || 0, s.y || 0, s.z || 0);
    });
    var spineCurve = new THREE.CatmullRomCurve3(spinePts, false, 'centripetal', 0.5);

    // Twist-free Parallel Transport (Bishop) frame — prevents 180° Frenet flips on S-curves & vertical spines!
    var tangents = [];
    var normals = [];
    var binormals = [];
    for (var ti = 0; ti <= segU; ti++) {
      tangents.push(spineCurve.getTangentAt(ti / segU).normalize());
    }
    var refUp = Array.isArray(o.up)
      ? new THREE.Vector3(o.up[0], o.up[1], o.up[2]).normalize()
      : new THREE.Vector3(0, 1, 0);
    if (Math.abs(tangents[0].dot(refUp)) > 0.92) {
      refUp.set(0, 0, 1);
      if (Math.abs(tangents[0].dot(refUp)) > 0.92) {
        refUp.set(1, 0, 0);
      }
    }
    var b0 = new THREE.Vector3().crossVectors(tangents[0], refUp).normalize();
    var n0 = new THREE.Vector3().crossVectors(b0, tangents[0]).normalize();
    binormals.push(b0);
    normals.push(n0);
    for (var fi = 1; fi <= segU; fi++) {
      var prevT = tangents[fi - 1];
      var curT = tangents[fi];
      var prevN = normals[fi - 1].clone();
      var axis = new THREE.Vector3().crossVectors(prevT, curT);
      if (axis.lengthSq() > 1e-10) {
        axis.normalize();
        var angle = Math.acos(Math.max(-1, Math.min(1, prevT.dot(curT))));
        prevN.applyAxisAngle(axis, angle);
      }
      prevN.sub(curT.clone().multiplyScalar(prevN.dot(curT))).normalize();
      var curB = new THREE.Vector3().crossVectors(curT, prevN).normalize();
      normals.push(prevN);
      binormals.push(curB);
    }

    function sampleParam(key, fallback, u) {
      var scaled = u * (slices.length - 1);
      var i0 = Math.max(0, Math.min(slices.length - 1, Math.floor(scaled)));
      var i1 = Math.min(slices.length - 1, i0 + 1);
      var f = smoothstep(0, 1, scaled - i0);
      var v0 = slices[i0][key] !== undefined ? slices[i0][key] : fallback;
      var v1 = slices[i1][key] !== undefined ? slices[i1][key] : fallback;
      return v0 + (v1 - v0) * f;
    }

    var positions = [];
    var uvs = [];
    var indices = [];
    var closedEnds = o.capEnds !== false;
    var midCenter = spineCurve.getPointAt(0.5);

    for (var iu = 0; iu <= segU; iu++) {
      var u = iu / segU;
      var center = spineCurve.getPointAt(u);
      var N = normals[iu];
      var B = binormals[iu];

      var rx = Math.max(0.004, sampleParam('rx', 0.25, u));
      var baseRy = Math.max(0.004, sampleParam('ry', rx, u));
      var ryTop = Math.max(0.004, sampleParam('ryTop', baseRy, u));
      var ryBottom = Math.max(0.004, sampleParam('ryBottom', baseRy, u));
      var squareness = sampleParam('squareness', 0.0, u);

      var capScale = 1.0;
      if (closedEnds) {
        if (u < 0.035) capScale = Math.sin((u / 0.035) * Math.PI * 0.5);
        else if (u > 0.965) capScale = Math.sin(((1 - u) / 0.035) * Math.PI * 0.5);
        capScale = Math.max(0.02, capScale);
      }

      for (var iv = 0; iv <= segV; iv++) {
        var v = iv / segV;
        var ang = v * Math.PI * 2;
        var ca = Math.cos(ang);
        var sa = Math.sin(ang);
        if (squareness > 0.01) {
          var pExp = 1.0 - Math.min(0.65, squareness);
          ca = Math.sign(ca) * Math.pow(Math.abs(ca), pExp);
          sa = Math.sign(sa) * Math.pow(Math.abs(sa), pExp);
        }
        var curRy = sa >= 0 ? ryTop : ryBottom;
        var lx = ca * rx * capScale;
        var ly = sa * curRy * capScale;

        var px = center.x + B.x * lx + N.x * ly;
        var py = center.y + B.y * lx + N.y * ly;
        var pz = center.z + B.z * lx + N.z * ly;
        positions.push(px, py, pz);
        uvs.push(v, u);
      }
    }

    // Verified outward-pointing winding: (c - a) x (b - a) = (+T) x (+N) = +B (outward!)
    var row = segV + 1;
    for (var ru = 0; ru < segU; ru++) {
      for (var rv = 0; rv < segV; rv++) {
        var a = ru * row + rv;
        var b = a + 1;
        var c = (ru + 1) * row + rv;
        var d = c + 1;
        indices.push(a, c, b);
        indices.push(b, c, d);
      }
    }

    // Mathematical outward-normal self-verification at mid-tube so faces can NEVER invert inside-out
    var midRow = Math.floor(segU * 0.5);
    var ia = (midRow * row) * 3;
    var ib = (midRow * row + 1) * 3;
    var ic = ((midRow + 1) * row) * 3;
    var ax = positions[ia], ay = positions[ia + 1], az = positions[ia + 2];
    var e1x = positions[ic] - ax, e1y = positions[ic + 1] - ay, e1z = positions[ic + 2] - az;
    var e2x = positions[ib] - ax, e2y = positions[ib + 1] - ay, e2z = positions[ib + 2] - az;
    var fnx = e1y * e2z - e1z * e2y;
    var fny = e1z * e2x - e1x * e2z;
    var fnz = e1x * e2y - e1y * e2x;
    var radx = ax - midCenter.x, rady = ay - midCenter.y, radz = az - midCenter.z;
    if (fnx * radx + fny * rady + fnz * radz < 0) {
      for (var ti2 = 0; ti2 < indices.length; ti2 += 3) {
        var tmpIdx = indices[ti2 + 1];
        indices[ti2 + 1] = indices[ti2 + 2];
        indices[ti2 + 2] = tmpIdx;
      }
    }

    var geo = new THREE.BufferGeometry();
    geo.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geo.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geo.setIndex(indices);
    geo.computeVertexNormals();
    return geo;
  }

  /**
   * Glossy anisotropic-like keratin material for realistic hair shafts, eyelashes, eyebrows, & beard strands.
   */
  function hairMaterial(colorHex, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var baseCol = new THREE.Color(colorHex !== undefined ? colorHex : 0x2b1b12);
    var c = document.createElement('canvas');
    c.width = 128;
    c.height = 256;
    var ctx = c.getContext('2d');
    ctx.fillStyle = '#' + baseCol.getHexString();
    ctx.fillRect(0, 0, 128, 256);
    var hiHex = '#' + baseCol.clone().offsetHSL(0.01, -0.04, 0.14).getHexString();
    var loHex = '#' + baseCol.clone().offsetHSL(0, 0.04, -0.09).getHexString();
    for (var x = 0; x < 128; x += 4) {
      ctx.fillStyle = (x % 8 === 0) ? hiHex : loHex;
      ctx.globalAlpha = 0.28;
      ctx.fillRect(x, 0, 2, 256);
    }
    var tex = new THREE.CanvasTexture(c);
    tex.wrapS = THREE.RepeatWrapping;
    tex.wrapT = THREE.RepeatWrapping;
    tex.repeat.set(2, 3);
    return new THREE.MeshPhysicalMaterial({
      map: tex,
      bumpMap: tex,
      bumpScale: 0.008,
      roughness: o.roughness !== undefined ? o.roughness : 0.28,
      metalness: 0.04,
      clearcoat: o.clearcoat !== undefined ? o.clearcoat : 0.72,
      clearcoatRoughness: 0.22,
      sheen: 0.85,
      sheenRoughness: 0.32,
      sheenColor: baseCol.clone().offsetHSL(0.01, -0.08, 0.28),
      side: o.side !== undefined ? o.side : THREE.DoubleSide
    });
  }

  /**
   * Sculpt a naturally curved, sharply tapered hair/eyelash/beard strand (root bulb -> smooth shaft -> razor-fine pointed tip).
   * Eliminates blunt vertical hotdog/pole cylinders (`CapsuleGeometry` / `CylinderGeometry`)!
   */
  function hairStrand(points, rootRadius, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var rBase = rootRadius || 0.032;
    var hasBulb = o.withBulb !== false;
    var vecs = Array.isArray(points) && points.length >= 2
      ? points.map(function (p) { return Array.isArray(p) ? { x: p[0], y: p[1], z: p[2] } : p; })
      : [
          { x: 0, y: 0, z: 0 },
          { x: 0.05, y: 0.45, z: 0.02 },
          { x: 0.16, y: 0.95, z: -0.02 },
          { x: 0.30, y: 1.42, z: 0.03 }
        ];
    var total = vecs.length;
    var slices = vecs.map(function (pt, idx) {
      var u = idx / Math.max(1, total - 1);
      var rad;
      if (hasBulb && u < 0.14) {
        var bu = u / 0.14;
        rad = rBase * (1.48 - 0.48 * smoothstep(0, 1, bu));
      } else {
        var su = hasBulb ? (u - 0.14) / 0.86 : u;
        rad = rBase * Math.max(0.05, 1.0 - 0.94 * Math.pow(su, 1.45));
      }
      return { x: pt.x, y: pt.y, z: pt.z, rx: rad, ryTop: rad, ryBottom: rad };
    });
    var geo = loftSlices(slices, {
      tubularSegments: o.tubularSegments || 44,
      radialSegments: o.radialSegments || 18,
      capEnds: true
    });
    var mat = o.material || hairMaterial(o.color !== undefined ? o.color : 0x2b1b12, o);
    var mesh = new THREE.Mesh(geo, mat);
    mesh.castShadow = true;
    return mesh;
  }

  /**
   * Build a multi-strand curved hair cluster / scalp patch so hair never looks like isolated vertical sticks.
   */
  function hairBundle(opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var grp = new THREE.Group();
    var count = o.count || 7;
    var spread = o.spread || 0.45;
    var height = o.height || 1.35;
    var tilt = o.tilt !== undefined ? o.tilt : 0.28;
    var rBase = o.rootRadius || 0.028;
    var mat = o.material || hairMaterial(o.color !== undefined ? o.color : 0x2b1b12, o);
    for (var i = 0; i < count; i++) {
      var frac = count > 1 ? (i / (count - 1)) - 0.5 : 0;
      var ox = frac * spread + Math.sin(i * 2.3) * 0.03;
      var oz = Math.cos(i * 1.9) * (spread * 0.28);
      var h = height * (0.84 + ((i * 37) % 28) / 100);
      var bend = tilt * h * (0.85 + ((i % 3) - 1) * 0.18);
      var strand = hairStrand([
        [ox, 0, oz],
        [ox + bend * 0.22, h * 0.34, oz + 0.02],
        [ox + bend * 0.62, h * 0.70, oz - 0.015],
        [ox + bend, h, oz + 0.02]
      ], rBase * (i === Math.floor(count * 0.5) ? 1.15 : 0.86), {
        withBulb: Boolean(o.withBulb),
        material: mat
      });
      grp.add(strand);
    }
    return grp;
  }

  /**
   * Curved 3D tube with smoothly varying radius along its length (ideal for J-stomach, colon, arteries, faucets, roots, limbs).
   */
  function variableTube(points, radii, opts) {
    var o = opts || {};
    var vecs = points.map(function (p) {
      return Array.isArray(p) ? { x: p[0], y: p[1], z: p[2] } : p;
    });
    if (vecs.length === 2) {
      vecs = [
        vecs[0],
        {
          x: (vecs[0].x + vecs[1].x) * 0.5,
          y: (vecs[0].y + vecs[1].y) * 0.5,
          z: (vecs[0].z + vecs[1].z) * 0.5
        },
        vecs[1]
      ];
    }
    var rList = Array.isArray(radii) ? radii : [radii || 0.12];
    var slices = vecs.map(function (pt, idx) {
      var rPos = (idx / Math.max(1, vecs.length - 1)) * (rList.length - 1);
      var r0 = Math.floor(rPos);
      var r1 = Math.min(rList.length - 1, r0 + 1);
      var rf = rPos - r0;
      var rad = rList[r0] + (rList[r1] - rList[r0]) * rf;
      return { x: pt.x, y: pt.y, z: pt.z, rx: rad, ryTop: rad, ryBottom: rad };
    });
    return loftSlices(slices, o);
  }

  /**
   * Clean warm-white / off-white studio cyclorama lighting (for KreatorLab light styles:
   * SKALA, BONGKAR, PRECISION, RANCANG, TIMEFORGE, INNERWORKS, ULIK).
   */
  function setupLightStudio(scene, renderer, bgHex) {
    var THREE = window.THREE;
    var bgColor = bgHex !== undefined ? bgHex : 0xeae8e3;
    scene.background = new THREE.Color(bgColor);
    scene.fog = new THREE.FogExp2(bgColor, 0.018);

    if (renderer) {
      renderer.shadowMap.enabled = true;
      renderer.shadowMap.type = THREE.PCFSoftShadowMap;
      if ('toneMapping' in renderer && THREE.ACESFilmicToneMapping) {
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.08;
      }
      if (!scene.environment) {
        scene.environment = createStudioEnv(renderer);
      }
    }

    var hemi = new THREE.HemisphereLight(0xffffff, 0xd6d3cd, 0.92);
    scene.add(hemi);

    var key = new THREE.DirectionalLight(0xfffcf5, 1.55);
    key.position.set(5.5, 9.5, 6.5);
    key.castShadow = true;
    key.shadow.mapSize.width = 1024;
    key.shadow.mapSize.height = 1024;
    key.shadow.bias = -0.0004;
    scene.add(key);

    var fill = new THREE.DirectionalLight(0xe0f2fe, 0.55);
    fill.position.set(-6.0, 4.5, 4.0);
    scene.add(fill);

    var floor = new THREE.Mesh(
      new THREE.CircleGeometry(28, 64),
      new THREE.MeshStandardMaterial({ color: bgColor, roughness: 0.92, metalness: 0.0, side: THREE.DoubleSide })
    );
    floor.rotation.x = -Math.PI * 0.5;
    floor.position.y = -1.6;
    floor.receiveShadow = true;
    scene.add(floor);
    return { key: key, fill: fill, hemi: hemi, floor: floor };
  }

  /**
   * Realistic 3D paneled football / soccer ball (classic black pentagons & white hexagons with seam grooves).
   */
  function soccerBall(radius) {
    var THREE = window.THREE;
    var r = radius || 0.24;
    var c = document.createElement('canvas');
    c.width = 512;
    c.height = 256;
    var ctx = c.getContext('2d');
    ctx.fillStyle = '#f8fafc';
    ctx.fillRect(0, 0, 512, 256);

    // Subtle hexagonal seam lattice + black pentagonal patches across equirectangular UV
    ctx.strokeStyle = '#334155';
    ctx.lineWidth = 3.5;
    var patchCoords = [
      [64, 64], [192, 58], [320, 64], [448, 58],
      [128, 128], [256, 132], [384, 128],
      [64, 194], [192, 198], [320, 194], [448, 198]
    ];
    patchCoords.forEach(function (pt, idx) {
      var px = pt[0], py = pt[1], pr = 26;
      ctx.fillStyle = '#14171f';
      ctx.beginPath();
      for (var k = 0; k < 5; k++) {
        var ang = (k / 5) * Math.PI * 2 - Math.PI * 0.5 + (idx % 2) * 0.3;
        var vx = px + Math.cos(ang) * pr;
        var vy = py + Math.sin(ang) * pr;
        if (k === 0) ctx.moveTo(vx, vy);
        else ctx.lineTo(vx, vy);
      }
      ctx.closePath();
      ctx.fill();
      ctx.stroke();

      for (var s = 0; s < 5; s++) {
        var sang = (s / 5) * Math.PI * 2 - Math.PI * 0.5 + (idx % 2) * 0.3;
        ctx.beginPath();
        ctx.moveTo(px + Math.cos(sang) * pr, py + Math.sin(sang) * pr);
        ctx.lineTo(px + Math.cos(sang) * (pr + 24), py + Math.sin(sang) * (pr + 24));
        ctx.stroke();
      }
    });

    var tex = new THREE.CanvasTexture(c);
    if ('colorSpace' in tex && THREE.SRGBColorSpace) tex.colorSpace = THREE.SRGBColorSpace;
    var mat = new THREE.MeshPhysicalMaterial({
      map: tex,
      bumpMap: tex,
      bumpScale: 0.008,
      roughness: 0.34,
      metalness: 0.03,
      clearcoat: 0.45,
      clearcoatRoughness: 0.25,
      side: THREE.DoubleSide
    });
    var mesh = new THREE.Mesh(new THREE.SphereGeometry(r, 36, 28), mat);
    mesh.castShadow = true;
    mesh.receiveShadow = true;
    return mesh;
  }

  /**
   * 3D Football / Sports Stadium Pitch (mowed dual-tone emerald turf stripes, crisp white pitch markings,
   * optional royal-blue perimeter ad-boards, and multi-colored tiered crowd grandstands — TARKAM & Stadion Taktik ready).
   */
  function footballPitch(width, depth, opts) {
    var THREE = window.THREE;
    var w = width || 12;
    var d = depth || 16;
    var o = opts || {};
    var grp = new THREE.Group();

    var c = document.createElement('canvas');
    c.width = 1024;
    c.height = 1024;
    var ctx = c.getContext('2d');
    var stripes = 12;
    for (var i = 0; i < stripes; i++) {
      ctx.fillStyle = (i % 2 === 0) ? '#3e9e6c' : '#47a876';
      ctx.fillRect(0, (i / stripes) * 1024, 1024, 1024 / stripes + 1);
    }

    // Crisp white pitch lines
    ctx.strokeStyle = '#ffffff';
    ctx.lineWidth = 10;
    var mx = 74, my = 64, pw = 1024 - mx * 2, ph = 1024 - my * 2;
    ctx.strokeRect(mx, my, pw, ph);
    // Halfway line & center circle
    ctx.beginPath();
    ctx.moveTo(mx, 512);
    ctx.lineTo(1024 - mx, 512);
    ctx.stroke();
    ctx.beginPath();
    ctx.arc(512, 512, 118, 0, Math.PI * 2);
    ctx.stroke();
    ctx.fillStyle = '#ffffff';
    ctx.beginPath();
    ctx.arc(512, 512, 11, 0, Math.PI * 2);
    ctx.fill();

    // Top & bottom penalty boxes + 6-yard boxes + penalty spots
    var boxW = pw * 0.56, boxH = ph * 0.17;
    var sixW = pw * 0.28, sixH = ph * 0.065;
    ctx.strokeRect(512 - boxW * 0.5, my, boxW, boxH);
    ctx.strokeRect(512 - sixW * 0.5, my, sixW, sixH);
    ctx.strokeRect(512 - boxW * 0.5, 1024 - my - boxH, boxW, boxH);
    ctx.strokeRect(512 - sixW * 0.5, 1024 - my - sixH, sixW, sixH);
    ctx.beginPath();
    ctx.arc(512, my + boxH * 0.68, 8, 0, Math.PI * 2);
    ctx.arc(512, 1024 - my - boxH * 0.68, 8, 0, Math.PI * 2);
    ctx.fill();

    var tex = new THREE.CanvasTexture(c);
    if ('colorSpace' in tex && THREE.SRGBColorSpace) tex.colorSpace = THREE.SRGBColorSpace;
    var turf = new THREE.Mesh(
      new THREE.PlaneGeometry(w, d),
      new THREE.MeshStandardMaterial({ map: tex, roughness: 0.78, metalness: 0.02, side: THREE.DoubleSide })
    );
    turf.rotation.x = -Math.PI * 0.5;
    turf.receiveShadow = true;
    grp.add(turf);

    if (o.withStadium !== false) {
      var boardMat = new THREE.MeshStandardMaterial({ color: o.boardColor || 0x1d4ed8, roughness: 0.38, metalness: 0.08, side: THREE.DoubleSide });
      var backBoard = new THREE.Mesh(new THREE.BoxGeometry(w + 4.0, 0.58, 0.16), boardMat);
      backBoard.position.set(0, 0.29, -d * 0.5 - 0.35);
      backBoard.castShadow = true;
      grp.add(backBoard);

      var trimLine = new THREE.Mesh(
        new THREE.BoxGeometry(w + 4.02, 0.06, 0.18),
        new THREE.MeshBasicMaterial({ color: 0xf8fafc })
      );
      trimLine.position.set(0, 0.56, -d * 0.5 - 0.35);
      grp.add(trimLine);

      // Steep dark-navy 10-row stadium grandstand bowl + 640 dense colorful crowd spectators
      var standMat = new THREE.MeshStandardMaterial({ color: 0x0c1426, roughness: 0.88, metalness: 0.05, side: THREE.DoubleSide });
      var rows = 10;
      var colsPerRow = 64;
      for (var t = 0; t < rows; t++) {
        var tier = new THREE.Mesh(new THREE.BoxGeometry(w + 6.5, 0.48, 0.62), standMat);
        tier.position.set(0, 0.52 + t * 0.42, -d * 0.5 - 0.82 - t * 0.54);
        grp.add(tier);
      }
      var crowdCols = [0xdc2626, 0xfacc15, 0x2563eb, 0xf8fafc, 0x38bdf8, 0xef4444, 0x1e3a8a, 0xeab308];
      var dotGeo = new THREE.SphereGeometry(0.115, 10, 8);
      dotGeo.scale(1.05, 1.35, 0.95);
      var crowdCount = rows * colsPerRow;
      var crowdInst = new THREE.InstancedMesh(
        dotGeo,
        new THREE.MeshStandardMaterial({ roughness: 0.52, metalness: 0.02 }),
        crowdCount
      );
      var dummy = new THREE.Object3D();
      var col = new THREE.Color();
      var spanW = w + 5.6;
      for (var ci = 0; ci < crowdCount; ci++) {
        var rowIdx = Math.floor(ci / colsPerRow);
        var colIdx = ci % colsPerRow;
        var jitterX = (((ci * 17) % 11) - 5) * 0.014;
        var cx = ((colIdx / (colsPerRow - 1)) - 0.5) * spanW + ((rowIdx % 2) * 0.11) + jitterX;
        var cy = 0.84 + rowIdx * 0.42 + (((ci * 13) % 7) * 0.01);
        var cz = -d * 0.5 - 0.78 - rowIdx * 0.54;
        dummy.position.set(cx, cy, cz);
        dummy.updateMatrix();
        crowdInst.setMatrixAt(ci, dummy.matrix);
        col.setHex(crowdCols[(ci * 11 + rowIdx * 3) % crowdCols.length]);
        crowdInst.setColorAt(ci, col);
      }
      crowdInst.instanceMatrix.needsUpdate = true;
      if (crowdInst.instanceColor) crowdInst.instanceColor.needsUpdate = true;
      grp.add(crowdInst);
    }

    return grp;
  }

  /**
   * 3D Football Goalpost with metallic white posts, crossbar, and woven 3D goal net mesh.
   */
  function goalPost(width, height, depth) {
    var THREE = window.THREE;
    var gw = width || 2.8;
    var gh = height || 1.35;
    var gd = depth || 0.75;
    var grp = new THREE.Group();
    var postMat = satinMetal(0xf8fafc, { roughness: 0.22, metalness: 0.35 });
    var r = 0.048;

    var leftP = new THREE.Mesh(new THREE.CylinderGeometry(r, r, gh, 18), postMat);
    leftP.position.set(-gw * 0.5, gh * 0.5, 0);
    leftP.castShadow = true;
    var rightP = leftP.clone();
    rightP.position.x = gw * 0.5;
    var bar = new THREE.Mesh(new THREE.CylinderGeometry(r, r, gw + r * 2, 18), postMat);
    bar.rotation.z = Math.PI * 0.5;
    bar.position.set(0, gh, 0);
    bar.castShadow = true;
    grp.add(leftP, rightP, bar);

    var netMat = new THREE.MeshBasicMaterial({
      color: 0xf1f5f9,
      wireframe: true,
      transparent: true,
      opacity: 0.46
    });
    var backNet = new THREE.Mesh(new THREE.PlaneGeometry(gw, gh, 20, 12), netMat);
    backNet.position.set(0, gh * 0.5, -gd);
    var topNet = new THREE.Mesh(new THREE.PlaneGeometry(gw, gd, 20, 7), netMat);
    topNet.rotation.x = -Math.PI * 0.5;
    topNet.position.set(0, gh, -gd * 0.5);
    var sideL = new THREE.Mesh(new THREE.PlaneGeometry(gd, gh, 7, 12), netMat);
    sideL.rotation.y = Math.PI * 0.5;
    sideL.position.set(-gw * 0.5, gh * 0.5, -gd * 0.5);
    var sideR = sideL.clone();
    sideR.position.x = gw * 0.5;
    grp.add(backNet, topNet, sideL, sideR);
    return grp;
  }

  /**
   * Curved 3D Tactical / Diagram Trajectory Arrow (supports animated `progress` 0..1 for free-kicks, passes, & mechanism callouts).
   */
  function trajectoryArrow3D(points, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var progress = o.progress !== undefined ? Math.max(0.06, Math.min(1, o.progress)) : 1.0;
    var colorHex = o.color !== undefined ? o.color : 0x111827;
    var radius = o.radius || 0.038;
    var rawVecs = (Array.isArray(points) && points.length >= 2 ? points : [[0, 0.1, 1.5], [0.6, 0.35, 0.2], [0.1, 0.15, -1.2]]).map(function (p) {
      return Array.isArray(p) ? new THREE.Vector3(p[0], p[1], p[2]) : new THREE.Vector3(p.x, p.y, p.z);
    });
    var fullCurve = new THREE.CatmullRomCurve3(rawVecs);
    var sampleCount = 32;
    var shaftEnd = Math.max(0.02, progress - 0.035);
    var subPts = [];
    for (var i = 0; i <= sampleCount; i++) {
      subPts.push(fullCurve.getPointAt((i / sampleCount) * shaftEnd));
    }
    var subCurve = new THREE.CatmullRomCurve3(subPts);
    var mat = new THREE.MeshStandardMaterial({
      color: colorHex,
      roughness: 0.32,
      metalness: 0.06,
      emissive: o.emissive !== undefined ? o.emissive : 0x000000,
      emissiveIntensity: o.emissiveIntensity || 0,
      side: THREE.DoubleSide
    });
    var grp = new THREE.Group();
    var shaft = new THREE.Mesh(new THREE.TubeGeometry(subCurve, 36, radius, 14, false), mat);
    shaft.castShadow = true;
    grp.add(shaft);

    var tipPos = fullCurve.getPointAt(progress);
    var tipTan = fullCurve.getTangentAt(progress).normalize();
    var coneH = radius * 7.2;
    var cone = new THREE.Mesh(new THREE.ConeGeometry(radius * 3.3, coneH, 22), mat);
    cone.position.copy(tipPos);
    cone.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), tipTan);
    cone.castShadow = true;
    grp.add(cone);
    return grp;
  }

  /**
   * Expressive Stylized 3D Character / Footballer Builder (supports KreatorLab 'chibi', 'lidi', and 'kotak' styles
   * with front & back squad numbers, 3D eyes/brows, sculpted hair/peci, short sleeves, and football boots).
   */
  function stylizedPlayer3D(opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var mode = String(o.mode || 'chibi').toLowerCase(); // 'chibi' | 'lidi' | 'kotak'
    var jerseyHex = o.jerseyColor !== undefined ? o.jerseyColor : 0xdc2626;
    var shortsHex = o.shortsColor !== undefined ? o.shortsColor : 0xf8fafc;
    var skinHex = o.skinColor !== undefined ? o.skinColor : 0xebb992;
    var hairHex = o.hairColor !== undefined ? o.hairColor : 0x1b1410;
    var grp = new THREE.Group();

    var skinMat = new THREE.MeshStandardMaterial({ color: skinHex, roughness: 0.52, metalness: 0.02, side: THREE.DoubleSide });
    var jerseyMat = new THREE.MeshStandardMaterial({ color: jerseyHex, roughness: 0.55, metalness: 0.03, side: THREE.DoubleSide });
    var shortsMat = new THREE.MeshStandardMaterial({ color: shortsHex, roughness: 0.60, metalness: 0.02, side: THREE.DoubleSide });
    var hairMat = new THREE.MeshStandardMaterial({ color: hairHex, roughness: 0.68, metalness: 0.02, side: THREE.DoubleSide });
    var darkMat = new THREE.MeshStandardMaterial({ color: 0x111827, roughness: 0.35, metalness: 0.05, side: THREE.DoubleSide });
    var whiteMat = new THREE.MeshBasicMaterial({ color: 0xffffff });
    var limbMat = mode === 'lidi' ? darkMat : skinMat;

    // Head group with genuine 3D eyes, catchlights, eyebrows, ears & tilted hair cap (never covers eyes!)
    var headGrp = new THREE.Group();
    headGrp.position.y = 1.24;
    var headMesh = mode === 'kotak'
      ? new THREE.Mesh(new THREE.CylinderGeometry(0.20, 0.20, 0.35, 24), skinMat)
      : new THREE.Mesh(new THREE.SphereGeometry(0.235, 32, 24), skinMat);
    headMesh.castShadow = true;
    headGrp.add(headMesh);

    if (mode !== 'kotak') {
      var earGeo = new THREE.SphereGeometry(0.045, 12, 10);
      var earL = new THREE.Mesh(earGeo, skinMat);
      earL.position.set(-0.225, -0.01, 0);
      var earR = earL.clone();
      earR.position.x = 0.225;
      headGrp.add(earL, earR);
    }

    var eyeZ = mode === 'kotak' ? 0.195 : 0.215;
    var eyeGeo = new THREE.SphereGeometry(0.028, 14, 12);
    var eyeL = new THREE.Mesh(eyeGeo, darkMat);
    eyeL.position.set(-0.075, 0.015, eyeZ);
    var eyeR = eyeL.clone();
    eyeR.position.x = 0.075;
    var glintGeo = new THREE.SphereGeometry(0.009, 8, 8);
    var glintL = new THREE.Mesh(glintGeo, whiteMat);
    glintL.position.set(-0.067, 0.024, eyeZ + 0.022);
    var glintR = glintL.clone();
    glintR.position.x = 0.083;
    headGrp.add(eyeL, eyeR, glintL, glintR);

    var expr = String(o.expression || 'focused');
    var browGeo = new THREE.BoxGeometry(0.058, 0.014, 0.016);
    var browL = new THREE.Mesh(browGeo, darkMat);
    browL.position.set(-0.075, 0.065, eyeZ + 0.004);
    var browR = browL.clone();
    browR.position.x = 0.075;
    if (expr === 'angry' || expr === 'focused') {
      browL.rotation.z = -0.15;
      browR.rotation.z = 0.15;
    } else if (expr === 'surprised') {
      browL.position.y = 0.082;
      browR.position.y = 0.082;
    }
    headGrp.add(browL, browR);

    var mouthMesh = expr === 'surprised'
      ? new THREE.Mesh(new THREE.TorusGeometry(0.024, 0.007, 10, 18), darkMat)
      : new THREE.Mesh(new THREE.BoxGeometry(0.062, 0.013, 0.015), darkMat);
    mouthMesh.position.set(0, -0.065, eyeZ - 0.005);
    headGrp.add(mouthMesh);

    if (o.hat === 'peci') {
      var peci = new THREE.Mesh(new THREE.CylinderGeometry(0.215, 0.225, 0.15, 24), darkMat);
      peci.position.y = 0.18;
      headGrp.add(peci);
    } else if (o.hat !== 'none') {
      var capHair = new THREE.Mesh(
        new THREE.SphereGeometry(0.246, 28, 18, 0, Math.PI * 2, 0, Math.PI * 0.50),
        hairMat
      );
      capHair.position.set(0, 0.02, -0.015);
      capHair.rotation.x = -0.34; // Tilted back so forehead & eyes are 100% clear!
      headGrp.add(capHair);
    }
    grp.add(headGrp);

    // Neck + Torso + Collar + Front/Back Squad Number Decals
    var neck = new THREE.Mesh(new THREE.CylinderGeometry(0.075, 0.085, 0.10, 16), skinMat);
    neck.position.y = 1.02;
    grp.add(neck);

    var torso = mode === 'kotak'
      ? new THREE.Mesh(new THREE.BoxGeometry(0.44, 0.46, 0.24), jerseyMat)
      : new THREE.Mesh(new THREE.CylinderGeometry(0.185, 0.215, 0.46, 24), jerseyMat);
    torso.position.y = 0.77;
    torso.castShadow = true;
    grp.add(torso);

    var collar = new THREE.Mesh(new THREE.TorusGeometry(0.115, 0.018, 10, 20), shortsMat);
    collar.rotation.x = Math.PI * 0.5;
    collar.position.y = 0.99;
    grp.add(collar);

    if (o.number !== undefined && o.number !== null && String(o.number) !== '') {
      var nc = document.createElement('canvas');
      nc.width = 256;
      nc.height = 256;
      var nctx = nc.getContext('2d');
      nctx.clearRect(0, 0, 256, 256);
      var jLum = new THREE.Color(jerseyHex).getHSL({ h: 0, s: 0, l: 0 }).l;
      nctx.fillStyle = jLum > 0.62 ? '#0f172a' : '#ffffff';
      nctx.font = '900 148px sans-serif';
      nctx.textAlign = 'center';
      nctx.textBaseline = 'middle';
      nctx.fillText(String(o.number), 128, 134);
      var numTex = new THREE.CanvasTexture(nc);
      if ('colorSpace' in numTex && THREE.SRGBColorSpace) numTex.colorSpace = THREE.SRGBColorSpace;
      var numMat = new THREE.MeshBasicMaterial({ map: numTex, transparent: true, depthWrite: false });

      if (mode === 'kotak') {
        var frontPl = new THREE.Mesh(new THREE.PlaneGeometry(0.26, 0.26), numMat);
        frontPl.position.set(0, 0.77, 0.125);
        var backPl = frontPl.clone();
        backPl.position.z = -0.125;
        backPl.rotation.y = Math.PI;
        grp.add(frontPl, backPl);
      } else {
        // Curved patch centered directly on +Z chest and -Z back!
        var frontPatch = new THREE.Mesh(
          new THREE.CylinderGeometry(0.193, 0.214, 0.28, 18, 1, true, -0.52, 1.04),
          numMat
        );
        frontPatch.position.y = 0.77;
        var backPatch = new THREE.Mesh(
          new THREE.CylinderGeometry(0.193, 0.214, 0.28, 18, 1, true, Math.PI - 0.52, 1.04),
          numMat
        );
        backPatch.position.y = 0.77;
        grp.add(frontPatch, backPatch);
      }
    }

    var shorts = mode === 'kotak'
      ? new THREE.Mesh(new THREE.BoxGeometry(0.43, 0.19, 0.23), shortsMat)
      : new THREE.Mesh(new THREE.CylinderGeometry(0.212, 0.198, 0.19, 22), shortsMat);
    shorts.position.y = 0.455;
    shorts.castShadow = true;
    grp.add(shorts);

    // Shoulder-pivoted arms with short jersey sleeves + hands hanging naturally down!
    function makeArm(sideSign) {
      var pivot = new THREE.Group();
      pivot.position.set(sideSign * 0.225, 0.95, 0);
      pivot.rotation.z = sideSign * 0.16;
      if (mode === 'kotak') {
        var bArm = new THREE.Mesh(new THREE.BoxGeometry(0.13, 0.40, 0.16), limbMat);
        bArm.position.y = -0.18;
        bArm.castShadow = true;
        pivot.add(bArm);
      } else if (mode === 'lidi') {
        var sArm = new THREE.Mesh(new THREE.CylinderGeometry(0.026, 0.024, 0.42, 12), darkMat);
        sArm.position.y = -0.19;
        pivot.add(sArm);
      } else {
        var shBall = new THREE.Mesh(new THREE.SphereGeometry(0.068, 14, 12), jerseyMat);
        var sleeve = new THREE.Mesh(new THREE.CylinderGeometry(0.068, 0.062, 0.15, 16), jerseyMat);
        sleeve.position.y = -0.075;
        var forearm = new THREE.Mesh(new THREE.CylinderGeometry(0.052, 0.046, 0.22, 16), skinMat);
        forearm.position.y = -0.25;
        var hand = new THREE.Mesh(new THREE.SphereGeometry(0.052, 14, 12), skinMat);
        hand.position.y = -0.365;
        sleeve.castShadow = true;
        forearm.castShadow = true;
        pivot.add(shBall, sleeve, forearm, hand);
      }
      return pivot;
    }
    var armL = makeArm(-1);
    var armR = makeArm(1);
    grp.add(armL, armR);

    // Legs + Team Football Socks + Cleat Boots
    var limbR = mode === 'lidi' ? 0.028 : 0.062;
    function makeLeg(sideSign) {
      var lGrp = new THREE.Group();
      lGrp.position.set(sideSign * 0.105, 0, 0);
      if (mode === 'kotak') {
        var kLeg = new THREE.Mesh(new THREE.BoxGeometry(0.17, 0.36, 0.19), limbMat);
        kLeg.position.y = 0.22;
        kLeg.castShadow = true;
        lGrp.add(kLeg);
      } else if (mode === 'lidi') {
        var lStick = new THREE.Mesh(new THREE.CylinderGeometry(limbR, limbR, 0.36, 12), darkMat);
        lStick.position.y = 0.22;
        lGrp.add(lStick);
      } else {
        var thigh = new THREE.Mesh(new THREE.CylinderGeometry(0.066, 0.058, 0.16, 16), skinMat);
        thigh.position.y = 0.30;
        var sock = new THREE.Mesh(new THREE.CylinderGeometry(0.060, 0.054, 0.18, 16), jerseyMat);
        sock.position.y = 0.14;
        thigh.castShadow = true;
        sock.castShadow = true;
        lGrp.add(thigh, sock);
      }
      var boot = new THREE.Mesh(new THREE.BoxGeometry(0.135, 0.075, 0.22), darkMat);
      boot.position.set(0, 0.038, 0.035);
      boot.castShadow = true;
      var sole = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.02, 0.23), whiteMat);
      sole.position.set(0, 0.01, 0.035);
      lGrp.add(boot, sole);
      return lGrp;
    }
    var legL = makeLeg(-1);
    var legR = makeLeg(1);
    grp.add(legL, legR);

    grp.userData.parts = { head: headGrp, torso: torso, legL: legL, legR: legR, armL: armL, armR: armR };
    return grp;
  }

  /**
   * Relatable Clothed Everyday 3D Human Character for Hook / Daily Symptom Scenes
   * (e.g. sleepy drooping eyes + full belly 'perut kekenyangan' after eating, thirsty external throat touch, tired posture —
   * ZERO creepy bald mannequin head, ZERO peeled neck pipes, ZERO exposed glass-ribcage organs!).
   */
  function everydayPerson3D(opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var skinHex = o.skinColor !== undefined ? o.skinColor : 0xd99b78;
    var hairHex = o.hairColor !== undefined ? o.hairColor : 0x1a120e;
    var shirtHex = o.shirtColor !== undefined ? o.shirtColor : 0x2563eb;
    var pantsHex = o.pantsColor !== undefined ? o.pantsColor : 0x1e293b;
    var pose = String(o.pose || 'full_sleepy').toLowerCase();
    var isFullBelly = o.fullBelly !== undefined ? Boolean(o.fullBelly) : (pose === 'full_sleepy');
    var isSleepy = o.eyes ? o.eyes === 'sleepy' : (pose === 'full_sleepy' || pose === 'tired');
    var seated = o.seated !== false;

    // Automatic Gender & HairStyle Resolution (NEVER render male short hair on haid/PMS/pregnancy topics!)
    var rawGender = String(o.gender || 'auto').toLowerCase().trim();
    var rawHair = String(o.hairStyle || 'auto').toLowerCase().trim();
    var isFemale = false;
    if (/^(female|woman|wanita|perempuan|cewek|ibu|girl|f)$/.test(rawGender) || /^(long|ponytail|bob|hijab|wavy)$/.test(rawHair)) {
      isFemale = true;
    } else if (/^(male|man|pria|cowok|laki|boy|m)$/.test(rawGender) || rawHair === 'short') {
      isFemale = false;
    } else {
      var ctxParts = [];
      try {
        if (typeof document !== 'undefined' && document.title) ctxParts.push(document.title);
        var hud = typeof window !== 'undefined' ? window.__KANTOR_HUD__ : null;
        if (hud) {
          if (hud.content_title) ctxParts.push(hud.content_title);
          if (hud.subtopic) ctxParts.push(hud.subtopic);
          if (hud.genre) ctxParts.push(hud.genre);
          if (Array.isArray(hud.scenes)) {
            for (var ci = 0; ci < hud.scenes.length; ci++) {
              var scItem = hud.scenes[ci];
              if (scItem && scItem.title) ctxParts.push(scItem.title);
              if (scItem && scItem.kicker) ctxParts.push(scItem.kicker);
            }
          }
        }
      } catch (_e) {}
      var ctxHay = ctxParts.join(' ').toLowerCase();
      if (/\b(haid|menstruasi|pms|dismenore|hamil|kehamilan|menyusui|keputihan|rahim|ovarium|nifas|menopause|wanita|perempuan|cewek|kesehatan_wanita_hormon)\b/.test(ctxHay)) {
        isFemale = true;
      } else if (/\b(jenggot|janggut|kumis|brewok|prostat|pria|cowok|laki-laki)\b/.test(ctxHay)) {
        isFemale = false;
      }
    }
    var hairStyle = rawHair !== 'auto' && rawHair !== ''
      ? rawHair
      : (isFemale ? 'long' : 'short');
    var hijabHex = o.hijabColor !== undefined ? o.hijabColor : new THREE.Color(shirtHex).offsetHSL(0.02, -0.10, -0.14).getHex();

    var grp = new THREE.Group();
    var skinMat = organTissueMaterial(skinHex, {
      roughness: 0.46,
      clearcoat: 0.08,
      clearcoatRoughness: 0.40,
      bumpScale: 0.004
    });
    var lidMat = organTissueMaterial(new THREE.Color(skinHex).offsetHSL(0, 0.03, -0.04).getHex(), {
      roughness: 0.48,
      clearcoat: 0.08,
      bumpScale: 0.003
    });
    lidMat.side = THREE.DoubleSide;
    var lipMat = organTissueMaterial(isFemale ? 0xc8646c : 0xb8645c, { roughness: isFemale ? 0.48 : 0.62, clearcoat: isFemale ? 0.14 : 0.06, bumpScale: 0.003 });
    var hairMat = new THREE.MeshPhysicalMaterial({
      color: hairHex,
      roughness: 0.36,
      metalness: 0.02,
      clearcoat: 0.45,
      clearcoatRoughness: 0.28,
      sheen: 0.35,
      sheenColor: new THREE.Color(hairHex).offsetHSL(0, 0, 0.18),
      side: THREE.DoubleSide
    });
    var shirtMat = fabricKnitMaterial(shirtHex, { roughness: 0.78 });
    var shirtTrimMat = fabricKnitMaterial(new THREE.Color(shirtHex).offsetHSL(0, 0.02, -0.10).getHex(), { roughness: 0.80 });
    var hijabMat = fabricKnitMaterial(hijabHex, { roughness: 0.72 });
    var pantsMat = new THREE.MeshStandardMaterial({ color: pantsHex, roughness: 0.82, side: THREE.DoubleSide });

    // 1. Clothed Torso: Trim Normal Chest Contrasting Clearly Against Prominent Rounded 'Perut Kekenyangan' Bulge!
    var shoulderRx = isFemale ? 0.355 : 0.40;
    var chestRx = isFemale ? 0.335 : 0.36;
    var bellyZ = isFullBelly ? 0.22 : 0.02;
    var bellyRx = isFullBelly ? (isFemale ? 0.41 : 0.44) : (isFemale ? 0.30 : 0.32);
    var bellyRyFront = isFullBelly ? 0.39 : 0.21;
    var torsoGeo = loftSlices([
      { x: 0, y: -0.04, z: 0.03, rx: isFemale ? 0.34 : 0.35, ryTop: 0.26, ryBottom: 0.20, squareness: 0.16 },
      { x: 0, y: 0.22, z: bellyZ, rx: bellyRx, ryTop: bellyRyFront, ryBottom: 0.21, squareness: 0.06 },
      { x: 0, y: 0.44, z: isFullBelly ? 0.11 : 0.02, rx: isFullBelly ? (isFemale ? 0.355 : 0.38) : (isFemale ? 0.315 : 0.34), ryTop: isFullBelly ? 0.28 : 0.22, ryBottom: 0.20, squareness: 0.14 },
      { x: 0, y: 0.62, z: 0.01, rx: chestRx, ryTop: isFemale ? 0.235 : 0.22, ryBottom: 0.20, squareness: isFemale ? 0.16 : 0.22 },
      { x: 0, y: 0.77, z: -0.01, rx: shoulderRx, ryTop: 0.20, ryBottom: 0.195, squareness: isFemale ? 0.20 : 0.28 },
      { x: 0, y: 0.91, z: -0.015, rx: isFemale ? 0.16 : 0.18, ryTop: 0.14, ryBottom: 0.14, squareness: 0.14 }
    ], { up: [0, 0, 1], tubularSegments: 52, radialSegments: 36, capEnds: true });
    var torso = new THREE.Mesh(torsoGeo, shirtMat);
    torso.castShadow = true;
    torso.receiveShadow = true;
    grp.add(torso);

    // Smooth rounded deltoid shoulder caps so sleeves flow seamlessly out of torso with ZERO step/gap!
    for (var shSide = -1; shSide <= 1; shSide += 2) {
      var deltoid = new THREE.Mesh(new THREE.SphereGeometry(isFemale ? 0.108 : 0.122, 20, 16), shirtMat);
      deltoid.scale.set(1.02, 0.94, 0.94);
      deltoid.position.set(shSide * (isFemale ? 0.315 : 0.35), 0.74, 0.00);
      deltoid.castShadow = true;
      grp.add(deltoid);
    }

    // Subtle snug shirt bottom waistband wrapping cleanly under the rounded full belly
    var waistHem = new THREE.Mesh(new THREE.TorusGeometry(0.345, 0.022, 12, 36), shirtTrimMat);
    waistHem.rotation.x = Math.PI * 0.5;
    waistHem.scale.set(1.04, isFullBelly ? 0.84 : 0.66, 1.0);
    waistHem.position.set(0, -0.02, isFullBelly ? 0.07 : 0.01);
    grp.add(waistHem);

    // Soft crew-neck shirt collar + 100% INTACT normal human skin neck (ZERO cutaway / ZERO exposed pipes!)
    var collar = new THREE.Mesh(new THREE.TorusGeometry(isFemale ? 0.146 : 0.162, 0.025, 14, 32), shirtTrimMat);
    collar.rotation.x = Math.PI * 0.5 + 0.09;
    collar.scale.set(1.04, 0.94, 1.0);
    collar.position.set(0, 0.90, -0.005);
    grp.add(collar);

    var neckScale = isFemale ? 0.86 : 1.0;
    var neck = new THREE.Mesh(
      loftSlices([
        { x: 0, y: 0.86, z: -0.015, rx: 0.142 * neckScale, ryTop: 0.132 * neckScale, ryBottom: 0.132 * neckScale, squareness: 0.10 },
        { x: 0, y: 0.99, z: -0.012, rx: 0.122 * neckScale, ryTop: 0.118 * neckScale, ryBottom: 0.118 * neckScale, squareness: 0.08 },
        { x: 0, y: 1.13, z: -0.018, rx: 0.126 * neckScale, ryTop: 0.122 * neckScale, ryBottom: 0.122 * neckScale, squareness: 0.08 }
      ], { up: [0, 0, 1], tubularSegments: 18, radialSegments: 26, capEnds: true }),
      skinMat
    );
    neck.castShadow = true;
    grp.add(neck);

    // 2. High-Resolution 64x48 Vertex-Sculpted Human Head + Full Hair + Expressive Sleepy Eyes
    var headPivot = new THREE.Group();
    headPivot.position.set(0, 1.03, 0.012);
    if (isSleepy) {
      headPivot.rotation.set(0.08, 0.06, -0.03);
    }
    grp.add(headPivot);

    var headGroup = new THREE.Group();
    headPivot.add(headGroup);

    function evalCranium(ux, uy, uz, outset) {
      var pad = outset || 0;
      var yCoord = (uy >= 0 ? 0.39 + 0.36 * uy : 0.39 + 0.35 * uy) + uy * pad * 1.12;
      var lowerU = uy < 0 ? -uy : 0;
      var upperU = uy > 0 ? uy : 0;
      var jawNarrow = 1.0 - 0.15 * Math.pow(lowerU, 2.3);
      var templeTaper = 1.0 - 0.04 * smoothstep(0.20, 0.90, upperU);
      var cheekFullness = uz > 0 ? 0.014 * Math.exp(-Math.pow((uy + 0.22) / 0.26, 2)) * Math.pow(Math.abs(ux), 1.1) : 0;
      var jawAngleFullness = 0.012 * Math.exp(-Math.pow((uy + 0.56) / 0.22, 2)) * Math.pow(Math.abs(ux), 1.4);
      var xCoord = ux * (0.262 * jawNarrow * templeTaper + cheekFullness + jawAngleFullness + pad * 1.06);

      var zCoord;
      if (uz >= 0) {
        var faceProfile = 1.0 - 0.10 * Math.pow(lowerU, 2.0);
        var zBase = uz * (0.234 * faceProfile + pad);
        var browBump = 0.009 * Math.exp(-Math.pow((uy - 0.24) / 0.14, 2)) * Math.exp(-Math.pow(ux / 0.58, 2)) * uz;
        var leftOrbit = Math.exp(-Math.pow((ux + 0.38) / 0.22, 2) - Math.pow((uy - 0.02) / 0.16, 2));
        var rightOrbit = Math.exp(-Math.pow((ux - 0.38) / 0.22, 2) - Math.pow((uy - 0.02) / 0.16, 2));
        var orbitRecess = pad > 0 ? 0 : -0.017 * (leftOrbit + rightOrbit) * uz;
        var chinBump = 0.018 * Math.exp(-Math.pow((uy + 0.80) / 0.20, 2)) * Math.exp(-Math.pow(ux / 0.38, 2)) * Math.sqrt(uz);
        zCoord = zBase + browBump + orbitRecess + chinBump;
      } else {
        var napeTuck = 1.0 - 0.32 * smoothstep(0.10, 0.94, lowerU);
        zCoord = uz * (0.272 * napeTuck + pad * 1.08);
      }
      return [xCoord, yCoord, zCoord];
    }

    var headGeo = new THREE.SphereGeometry(1, 64, 48);
    var hPos = headGeo.attributes.position;
    for (var hi = 0; hi < hPos.count; hi++) {
      var pt = evalCranium(hPos.getX(hi), hPos.getY(hi), hPos.getZ(hi), 0);
      hPos.setXYZ(hi, pt[0], pt[1], pt[2]);
    }
    headGeo.computeVertexNormals();
    var headMesh = new THREE.Mesh(headGeo, skinMat);
    headMesh.castShadow = true;
    headGroup.add(headMesh);

    // 2B. Form-Fitted Volumetric Full Hair Shell + Gender-Accurate Sculpted Hairstyles (short / long / ponytail / bob / hijab)
    function hairMarginScore(ux, uy, uz) {
      // Forehead hairline (uz > 0.12, |ux| < 0.80): clean natural hairline at uy ~= 0.56 (local y ~= 0.59, well above brows!)
      var frontBlend = smoothstep(-0.08, 0.28, uz);
      var sideBlend = smoothstep(0.68, 0.90, Math.abs(ux));
      var foreheadLine = (hairStyle === 'hijab') ? 0.48 : (0.56 - 0.07 * Math.pow(Math.min(1, Math.abs(ux) / 0.78), 2));
      var templeSideburnLine = (hairStyle === 'hijab') ? -0.35 : (isFemale ? -0.08 : 0.12);
      var backNapeLine = (hairStyle === 'hijab') ? -0.92 : (isFemale ? -0.72 : -0.56);
      var frontTarget = foreheadLine * (1 - sideBlend) + templeSideburnLine * sideBlend;
      // Clean arch over ears for short male hair; softer coverage for female/hijab
      var earArch = (hairStyle === 'hijab')
        ? 0
        : Math.exp(-Math.pow((uz + 0.05) / 0.18, 2)) * smoothstep(0.72, 0.90, Math.abs(ux)) * (isFemale ? 0.08 : 0.28);
      var threshold = backNapeLine * (1 - frontBlend) + frontTarget * frontBlend + earArch;
      return uy - threshold;
    }

    var shellMat = (hairStyle === 'hijab') ? hijabMat : hairMat;
    var rawHairSphere = new THREE.SphereGeometry(1, 56, 42);
    var rhPos = rawHairSphere.attributes.position;
    var rhIdx = rawHairSphere.index;
    var hairScores = new Float32Array(rhPos.count);
    for (var rsi = 0; rsi < rhPos.count; rsi++) {
      var rux = rhPos.getX(rsi);
      var ruy = rhPos.getY(rsi);
      var ruz = rhPos.getZ(rsi);
      var sc = hairMarginScore(rux, ruy, ruz);
      hairScores[rsi] = sc;
      var wave = (hairStyle === 'hijab') ? 0.0015 : (0.0045 * Math.sin(Math.atan2(rux, ruz) * 16 + ruy * 7));
      var crownLift = ruy > 0 ? (isFemale ? 0.024 : 0.016) * Math.pow(ruy, 1.5) : 0;
      var basePad = (hairStyle === 'hijab') ? 0.036 : 0.028;
      var outset = sc > -0.05 ? (-0.002 + (basePad + crownLift + wave) * smoothstep(-0.02, 0.18, sc)) : -0.012;
      var hpt = evalCranium(rux, ruy, ruz, outset);
      rhPos.setXYZ(rsi, hpt[0], hpt[1] + (sc > 0 ? crownLift * 0.65 : 0), hpt[2]);
    }
    var keptIndices = [];
    for (var ti = 0; ti < rhIdx.count; ti += 3) {
      var ia = rhIdx.getX(ti);
      var ib = rhIdx.getX(ti + 1);
      var ic = rhIdx.getX(ti + 2);
      if (hairScores[ia] > -0.015 || hairScores[ib] > -0.015 || hairScores[ic] > -0.015) {
        keptIndices.push(ia, ib, ic);
      }
    }
    rawHairSphere.setIndex(keptIndices);
    rawHairSphere.computeVertexNormals();
    var hairShell = new THREE.Mesh(rawHairSphere, shellMat);
    hairShell.castShadow = true;
    headGroup.add(hairShell);

    if (hairStyle === 'hijab') {
      // Smooth modest hijab frame around chin/neck + draped fabric covering shoulders & upper chest
      var hijabUnderChin = new THREE.Mesh(
        new THREE.TorusGeometry(0.168, 0.045, 14, 32),
        hijabMat
      );
      hijabUnderChin.rotation.x = Math.PI * 0.44;
      hijabUnderChin.position.set(0, 0.04, 0.01);
      headGroup.add(hijabUnderChin);

      var hijabDrapeGeo = loftSlices([
        { x: 0, y: 0.56, z: 0.00, rx: 0.365, ryTop: 0.255, ryBottom: 0.235, squareness: 0.12 },
        { x: 0, y: 0.74, z: -0.01, rx: 0.345, ryTop: 0.235, ryBottom: 0.225, squareness: 0.10 },
        { x: 0, y: 0.91, z: -0.01, rx: 0.215, ryTop: 0.195, ryBottom: 0.195, squareness: 0.08 },
        { x: 0, y: 1.07, z: -0.02, rx: 0.225, ryTop: 0.185, ryBottom: 0.210, squareness: 0.08 }
      ], { up: [0, 0, 1], tubularSegments: 26, radialSegments: 32, capEnds: true });
      var hijabDrape = new THREE.Mesh(hijabDrapeGeo, hijabMat);
      hijabDrape.castShadow = true;
      grp.add(hijabDrape);
    } else if (isFemale) {
      // Soft center/side-parted feminine curtain bangs framing forehead & cheekbones cleanly
      var femaleBangs = [
        { pts: [[0.01, 0.76, 0.08], [-0.08, 0.71, 0.20], [-0.18, 0.58, 0.22], [-0.25, 0.38, 0.15]], r: [0.036, 0.042, 0.034, 0.022] },
        { pts: [[-0.01, 0.76, 0.08], [0.09, 0.71, 0.20], [0.19, 0.58, 0.22], [0.25, 0.38, 0.15]], r: [0.036, 0.042, 0.034, 0.022] },
        { pts: [[-0.05, 0.79, 0.00], [-0.16, 0.70, 0.13], [-0.24, 0.50, 0.14], [-0.27, 0.26, 0.09]], r: [0.038, 0.044, 0.038, 0.028] },
        { pts: [[0.05, 0.79, 0.00], [0.16, 0.70, 0.13], [0.24, 0.50, 0.14], [0.27, 0.26, 0.09]], r: [0.038, 0.044, 0.038, 0.028] }
      ];
      for (var fbi = 0; fbi < femaleBangs.length; fbi++) {
        var fb = femaleBangs[fbi];
        var fbMesh = new THREE.Mesh(
          variableTube(fb.pts, fb.r, { tubularSegments: 22, radialSegments: 12, capEnds: true }),
          hairMat
        );
        fbMesh.castShadow = true;
        headGroup.add(fbMesh);
      }

      if (hairStyle === 'ponytail') {
        // High tidy ponytail with accent scrunchy band at back of crown
        var tieBand = new THREE.Mesh(
          new THREE.TorusGeometry(0.068, 0.022, 12, 24),
          new THREE.MeshStandardMaterial({ color: shirtHex, roughness: 0.55 })
        );
        tieBand.position.set(0, 0.48, -0.30);
        tieBand.rotation.x = Math.PI * 0.42;
        headGroup.add(tieBand);

        var ponyStrands = [
          { pts: [[0, 0.48, -0.30], [0, 0.42, -0.42], [0, 0.20, -0.45], [0, -0.08, -0.40], [0, -0.32, -0.34]], r: [0.058, 0.082, 0.095, 0.072, 0.026] },
          { pts: [[-0.03, 0.47, -0.31], [-0.07, 0.34, -0.42], [-0.08, 0.08, -0.42], [-0.04, -0.22, -0.36]], r: [0.040, 0.056, 0.052, 0.022] },
          { pts: [[0.03, 0.47, -0.31], [0.07, 0.34, -0.42], [0.08, 0.08, -0.42], [0.04, -0.22, -0.36]], r: [0.040, 0.056, 0.052, 0.022] }
        ];
        for (var psi = 0; psi < ponyStrands.length; psi++) {
          var ps = ponyStrands[psi];
          var psMesh = new THREE.Mesh(
            variableTube(ps.pts, ps.r, { tubularSegments: 24, radialSegments: 14, capEnds: true }),
            hairMat
          );
          psMesh.castShadow = true;
          headGroup.add(psMesh);
        }
      } else {
        // Long layered shoulder-length hair ('long' default) or chic chin-length 'bob'
        var isBob = hairStyle === 'bob';
        var dropBottomY = isBob ? 0.06 : -0.26;
        var midDropY = isBob ? 0.28 : 0.14;
        var backCurtain = new THREE.Mesh(
          loftSlices([
            { x: 0, y: dropBottomY, z: isBob ? -0.14 : -0.23, rx: isBob ? 0.295 : 0.345, ryTop: 0.075, ryBottom: 0.095, squareness: 0.14 },
            { x: 0, y: midDropY, z: -0.22, rx: 0.325, ryTop: 0.095, ryBottom: 0.115, squareness: 0.10 },
            { x: 0, y: 0.44, z: -0.17, rx: 0.300, ryTop: 0.110, ryBottom: 0.145, squareness: 0.08 },
            { x: 0, y: 0.66, z: -0.09, rx: 0.255, ryTop: 0.115, ryBottom: 0.140, squareness: 0.06 }
          ], { up: [0, 0, 1], tubularSegments: 26, radialSegments: 28, capEnds: true }),
          hairMat
        );
        backCurtain.castShadow = true;
        headGroup.add(backCurtain);

        // Twin flowing side hair tresses draping gracefully along both sides of face & shoulders (unmistakably female!)
        for (var sideF = -1; sideF <= 1; sideF += 2) {
          var sidePts = isBob
            ? [
                [sideF * 0.24, 0.56, 0.03],
                [sideF * 0.295, 0.36, 0.05],
                [sideF * 0.275, 0.16, 0.06],
                [sideF * 0.205, 0.05, 0.08]
              ]
            : [
                [sideF * 0.24, 0.56, 0.03],
                [sideF * 0.305, 0.34, 0.05],
                [sideF * 0.320, 0.08, 0.06],
                [sideF * 0.335, -0.14, 0.08],
                [sideF * 0.295, -0.32, 0.10]
              ];
          var sideRad = isBob
            ? [0.052, 0.068, 0.060, 0.030]
            : [0.054, 0.070, 0.072, 0.064, 0.032];
          var sideLock = new THREE.Mesh(
            variableTube(sidePts, sideRad, { tubularSegments: 24, radialSegments: 14, capEnds: true }),
            hairMat
          );
          sideLock.castShadow = true;
          headGroup.add(sideLock);

          var backSidePts = isBob
            ? [
                [sideF * 0.21, 0.54, -0.10],
                [sideF * 0.27, 0.32, -0.12],
                [sideF * 0.24, 0.09, -0.10]
              ]
            : [
                [sideF * 0.21, 0.54, -0.10],
                [sideF * 0.29, 0.28, -0.14],
                [sideF * 0.32, -0.02, -0.16],
                [sideF * 0.30, -0.28, -0.14]
              ];
          var backSideRad = isBob
            ? [0.056, 0.068, 0.036]
            : [0.058, 0.076, 0.074, 0.036];
          var backSideLock = new THREE.Mesh(
            variableTube(backSidePts, backSideRad, { tubularSegments: 22, radialSegments: 12, capEnds: true }),
            hairMat
          );
          backSideLock.castShadow = true;
          headGroup.add(backSideLock);
        }
      }
    } else {
      // 5 Layered Swept Short Male Front Hair Locks adding soft natural volume above the forehead (local y = 0.58..0.78)
      var hairLocks = [
        { pts: [[-0.16, 0.72, 0.08], [-0.07, 0.70, 0.19], [0.04, 0.63, 0.245], [0.13, 0.59, 0.225]], r: [0.032, 0.040, 0.030, 0.012] },
        { pts: [[-0.08, 0.76, 0.04], [0.02, 0.74, 0.17], [0.12, 0.67, 0.228], [0.20, 0.61, 0.190]], r: [0.034, 0.042, 0.032, 0.012] },
        { pts: [[-0.20, 0.69, 0.05], [-0.17, 0.65, 0.165], [-0.11, 0.60, 0.225]], r: [0.028, 0.032, 0.012] },
        { pts: [[0.06, 0.77, 0.02], [0.15, 0.72, 0.14], [0.22, 0.64, 0.175]], r: [0.030, 0.034, 0.013] },
        { pts: [[-0.04, 0.79, -0.04], [0.03, 0.79, 0.09], [0.09, 0.73, 0.185]], r: [0.032, 0.036, 0.016] }
      ];
      for (var hli = 0; hli < hairLocks.length; hli++) {
        var hl = hairLocks[hli];
        var lockMesh = new THREE.Mesh(
          variableTube(hl.pts, hl.r, { tubularSegments: 20, radialSegments: 12, capEnds: true }),
          hairMat
        );
        lockMesh.castShadow = true;
        headGroup.add(lockMesh);
      }
    }

    // 2C. Anatomical Nose, Parted Dry/Sleepy Lips & Sculpted Ears
    var noseMesh = new THREE.Mesh(
      variableTube(
        [[0, 0.408, 0.216], [0, 0.340, 0.248], [0, 0.272, 0.280], [0, 0.234, 0.235]],
        [0.017, 0.021, 0.026, 0.017],
        { tubularSegments: 22, radialSegments: 14, capEnds: true }
      ),
      skinMat
    );
    headGroup.add(noseMesh);

    var nostrilMat = new THREE.MeshBasicMaterial({ color: 0x3d1a12 });
    for (var ns = -1; ns <= 1; ns += 2) {
      var ala = new THREE.Mesh(new THREE.SphereGeometry(0.020, 14, 12), skinMat);
      ala.scale.set(0.95, 0.80, 1.15);
      ala.position.set(ns * 0.028, 0.255, 0.244);
      headGroup.add(ala);

      var nostril = new THREE.Mesh(new THREE.SphereGeometry(0.007, 10, 8), nostrilMat);
      nostril.scale.set(0.85, 0.42, 1.20);
      nostril.position.set(ns * 0.019, 0.242, 0.252);
      headGroup.add(nostril);
    }

    var mouthCavity = new THREE.Mesh(
      new THREE.CapsuleGeometry(0.010, 0.064, 6, 12),
      new THREE.MeshBasicMaterial({ color: 0x2a090d })
    );
    mouthCavity.rotation.z = Math.PI * 0.5;
    mouthCavity.scale.set(0.58, 1.0, 0.70);
    mouthCavity.position.set(0, 0.162, 0.214);
    headGroup.add(mouthCavity);

    headGroup.add(
      new THREE.Mesh(
        variableTube(
          [
            [-0.060, 0.162, 0.198], [-0.033, 0.174, 0.224], [-0.013, 0.179, 0.233],
            [0.0, 0.175, 0.234], [0.013, 0.179, 0.233], [0.033, 0.174, 0.224], [0.060, 0.162, 0.198]
          ],
          [0.0045, 0.010, 0.0125, 0.0115, 0.0125, 0.010, 0.0045],
          { tubularSegments: 22, radialSegments: 10, capEnds: true }
        ),
        lipMat
      ),
      new THREE.Mesh(
        variableTube(
          [[-0.056, 0.154, 0.196], [-0.027, 0.145, 0.224], [0.0, 0.142, 0.232], [0.027, 0.145, 0.224], [0.056, 0.154, 0.196]],
          [0.0045, 0.0115, 0.0145, 0.0115, 0.0045],
          { tubularSegments: 18, radialSegments: 10, capEnds: true }
        ),
        lipMat
      )
    );

    for (var es = -1; es <= 1; es += 2) {
      var earGroup = new THREE.Group();
      earGroup.position.set(es * 0.264, 0.362, -0.014);
      earGroup.rotation.set(0.05, es * 0.28, -es * 0.06);
      earGroup.scale.setScalar(1.10);
      var concha = new THREE.Mesh(new THREE.SphereGeometry(0.048, 16, 14), skinMat);
      concha.scale.set(0.35, 1.24, 0.78);
      earGroup.add(concha);
      earGroup.add(
        new THREE.Mesh(
          variableTube(
            [
              [0, 0.024, 0.019], [es * 0.008, 0.062, 0.005], [es * 0.011, 0.044, -0.030],
              [es * 0.009, -0.014, -0.033], [es * 0.004, -0.058, -0.010], [0, -0.054, 0.015]
            ],
            [0.009, 0.0125, 0.0125, 0.0115, 0.014, 0.0125],
            { tubularSegments: 20, radialSegments: 10, capEnds: true }
          ),
          skinMat
        )
      );
      headGroup.add(earGroup);
    }

    // 2D. Studio-Grade Half-Lidded Heavy Sleepy Eyes (or Awake Eyes) + Expressive Brows
    function buildExpressiveEye(sideSign) {
      var eyeRoot = new THREE.Group();
      var rEye = 0.056;

      var socketCushion = new THREE.Mesh(
        new THREE.SphereGeometry(rEye * 1.15, 20, 14),
        organTissueMaterial(0xa6684c, { roughness: 0.58, clearcoat: 0.04, bumpScale: 0.002 })
      );
      socketCushion.scale.set(1.12, 0.92, 0.50);
      socketCushion.position.set(0, 0.0, -0.016);
      eyeRoot.add(socketCushion);

      var eyeball = new THREE.Group();
      eyeRoot.add(eyeball);

      var sclera = new THREE.Mesh(
        new THREE.SphereGeometry(rEye, 26, 20),
        new THREE.MeshStandardMaterial({ color: 0xffffff, emissive: 0xfef3c7, emissiveIntensity: 0.08, roughness: 0.20 })
      );
      sclera.scale.set(1.04, 0.96, 0.95);
      eyeball.add(sclera);

      var irisGroup = new THREE.Group();
      irisGroup.position.set(0, isSleepy ? -0.004 : 0.0, 0);
      eyeball.add(irisGroup);

      var limbus = new THREE.Mesh(new THREE.CircleGeometry(0.0315, 26), new THREE.MeshBasicMaterial({ color: 0x1e0e05 }));
      limbus.position.z = rEye * 0.925;
      irisGroup.add(limbus);

      var outerIris = new THREE.Mesh(new THREE.CircleGeometry(0.0285, 26), new THREE.MeshStandardMaterial({ color: 0x6b3710, roughness: 0.32 }));
      outerIris.position.z = rEye * 0.932;
      irisGroup.add(outerIris);

      var innerIris = new THREE.Mesh(
        new THREE.RingGeometry(0.0125, 0.0225, 24),
        new THREE.MeshStandardMaterial({ color: 0xb45309, emissive: 0x78350f, emissiveIntensity: 0.22, roughness: 0.28 })
      );
      innerIris.position.z = rEye * 0.938;
      irisGroup.add(innerIris);

      var pupil = new THREE.Mesh(new THREE.CircleGeometry(0.0126, 22), new THREE.MeshBasicMaterial({ color: 0x050507 }));
      pupil.position.z = rEye * 0.945;
      irisGroup.add(pupil);

      var corneaDome = new THREE.Mesh(
        new THREE.SphereGeometry(0.031, 18, 12, 0, Math.PI * 2, 0, Math.PI * 0.44),
        glassLiquidMaterial(0xffffff, { opacity: 0.18, roughness: 0.02 })
      );
      corneaDome.rotation.x = Math.PI * 0.5;
      corneaDome.position.z = rEye * 0.77;
      irisGroup.add(corneaDome);

      var catch1 = new THREE.Mesh(new THREE.SphereGeometry(0.0050, 10, 8), new THREE.MeshBasicMaterial({ color: 0xffffff }));
      catch1.position.set(-0.008, -0.006, rEye * 0.985);
      var catch2 = new THREE.Mesh(new THREE.SphereGeometry(0.0028, 8, 8), new THREE.MeshBasicMaterial({ color: 0xe0f2fe }));
      catch2.position.set(0.010, -0.012, rEye * 0.975);
      irisGroup.add(catch1, catch2);

      var upperLidPivot = new THREE.Group();
      eyeRoot.add(upperLidPivot);

      var rLid = rEye * 1.10;
      var upperLidCap = new THREE.Mesh(
        new THREE.SphereGeometry(rLid, 26, 16, 0, Math.PI * 2, 0, Math.PI * 0.50),
        lidMat
      );
      upperLidCap.scale.set(1.08, 1.0, 1.02);
      upperLidPivot.add(upperLidCap);

      var lashLinePts = [];
      var lashRadii = [];
      for (var li = 0; li <= 16; li++) {
        var lu0 = li / 16;
        var ang0 = -1.08 + lu0 * 2.16;
        lashLinePts.push([Math.sin(ang0) * rLid * 1.07, 0.0, Math.cos(ang0) * rLid * 1.01]);
        lashRadii.push(0.0024 + Math.sin(lu0 * Math.PI) * 0.0032);
      }
      upperLidPivot.add(
        new THREE.Mesh(
          variableTube(lashLinePts, lashRadii, { tubularSegments: 22, radialSegments: 8, capEnds: true }),
          new THREE.MeshStandardMaterial({ color: 0x23120b, roughness: 0.42 })
        )
      );

      for (var l = 0; l < 6; l++) {
        var lu = (l + 0.45) / 6.2;
        var lAng = (-0.70 + lu * 1.60) * sideSign;
        var outSweep = (-0.08 + lu * 0.54) * sideSign;
        var len = 0.012 + lu * 0.010;
        var bx = Math.sin(lAng) * rLid * 1.06;
        var bz = Math.cos(lAng) * rLid * 1.00;
        var lashPts = [
          [bx, 0.0, bz],
          [bx + outSweep * 0.012, -0.003, bz + len * 0.48],
          [bx + outSweep * 0.023, -0.004, bz + len * 0.85],
          [bx + outSweep * 0.032, -0.001, bz + len * 1.06]
        ];
        upperLidPivot.add(hairStrand(lashPts, 0.0024, { tipRadius: 0.00025, material: hairMat, tubularSegments: 10, radialSegments: 8 }));
      }

      upperLidPivot.rotation.x = isSleepy ? 0.095 : -0.26;

      var lowerLidCap = new THREE.Mesh(
        new THREE.SphereGeometry(rEye * 1.08, 24, 12, 0, Math.PI * 2, Math.PI * 0.67, Math.PI * 0.33),
        lidMat
      );
      lowerLidCap.scale.set(1.07, 1.0, 1.01);
      lowerLidCap.rotation.x = 0.04;
      eyeRoot.add(lowerLidCap);

      if (isSleepy) {
        var bagPts = [];
        for (var bi = 0; bi <= 12; bi++) {
          var bu = bi / 12;
          var bAng = -0.90 + bu * 1.80;
          bagPts.push([Math.sin(bAng) * rLid * 1.06, -0.036 - Math.cos(bAng) * 0.011, Math.cos(bAng) * rLid * 0.89]);
        }
        eyeRoot.add(
          new THREE.Mesh(
            variableTube(bagPts, [0.0016, 0.0040, 0.0052, 0.0040, 0.0016], { tubularSegments: 16, radialSegments: 8, capEnds: true }),
            organTissueMaterial(0x9e5e44, { roughness: 0.62, bumpScale: 0.002 })
          )
        );
      }

      return { eyeRoot: eyeRoot, upperLidPivot: upperLidPivot, eyeball: eyeball };
    }

    var leftEye = buildExpressiveEye(-1);
    leftEye.eyeRoot.position.set(-0.098, 0.396, 0.174);
    leftEye.eyeRoot.rotation.y = -0.14;
    headGroup.add(leftEye.eyeRoot);

    var rightEye = buildExpressiveEye(1);
    rightEye.eyeRoot.position.set(0.098, 0.396, 0.174);
    rightEye.eyeRoot.rotation.y = 0.14;
    headGroup.add(rightEye.eyeRoot);

    var brows = [];
    for (var bs = -1; bs <= 1; bs += 2) {
      var browPivot = new THREE.Group();
      browPivot.position.set(bs * 0.098, 0.484, 0.216);
      var browPts = [
        [-bs * 0.055, 0.005, 0.005],
        [-bs * 0.015, 0.012, 0.012],
        [bs * 0.028, 0.004, 0.003],
        [bs * 0.066, -0.015, -0.016]
      ];
      browPivot.add(
        new THREE.Mesh(
          variableTube(browPts, [0.0095, 0.0125, 0.0095, 0.0035], { tubularSegments: 16, radialSegments: 10, capEnds: true }),
          hairMat
        )
      );
      if (isSleepy) {
        browPivot.rotation.z = -bs * 0.06;
      }
      headGroup.add(browPivot);
      brows.push({ pivot: browPivot, side: bs });
    }

    // 3. Expressive Clothed Sleeves, Forearms & Sculpted 5-Finger Hands (seamless shoulder-to-sleeve transition, ZERO floating cuff ring!)
    function buildCurvedArm(pts, sleeveSplitIdx, handRot) {
      var armGrp = new THREE.Group();
      var slPts = pts.slice(0, sleeveSplitIdx + 1);
      var skPts = pts.slice(sleeveSplitIdx);
      var slRadii = slPts.map(function (_, idx) {
        return 0.114 - (idx / Math.max(1, slPts.length - 1)) * 0.018;
      });
      var slMesh = new THREE.Mesh(
        variableTube(slPts, slRadii, { tubularSegments: 20, radialSegments: 18, capEnds: true }),
        shirtMat
      );
      var skMesh = new THREE.Mesh(
        variableTube(skPts, [0.072, 0.060, 0.050], { tubularSegments: 24, radialSegments: 18, capEnds: true }),
        skinMat
      );
      slMesh.castShadow = true;
      skMesh.castShadow = true;
      armGrp.add(slMesh, skMesh);

      var endPt = skPts[skPts.length - 1];
      var handGrp = new THREE.Group();
      handGrp.position.set(endPt[0], endPt[1], endPt[2]);
      if (handRot) handGrp.rotation.set(handRot[0], handRot[1], handRot[2]);

      var palm = new THREE.Mesh(new THREE.SphereGeometry(0.058, 16, 14), skinMat);
      palm.scale.set(1.15, 0.58, 1.02);
      palm.castShadow = true;
      handGrp.add(palm);

      for (var fi = 0; fi < 4; fi++) {
        var fz = -0.033 + fi * 0.022;
        var flen = 0.052 + (fi === 1 || fi === 2 ? 0.010 : 0);
        var finger = new THREE.Mesh(
          variableTube([[0.038, 0.0, fz], [0.038 + flen * 0.55, -0.010, fz], [0.038 + flen, -0.022, fz]], [0.013, 0.011, 0.008], { tubularSegments: 10, radialSegments: 8, capEnds: true }),
          skinMat
        );
        handGrp.add(finger);
      }
      var thumb = new THREE.Mesh(
        variableTube([[0.01, 0.008, 0.042], [0.040, 0.004, 0.066]], [0.015, 0.010], { tubularSegments: 8, radialSegments: 8, capEnds: true }),
        skinMat
      );
      handGrp.add(thumb);
      armGrp.add(handGrp);
      return armGrp;
    }

    // Right hand rests flat & flush across the rounded full belly ('perut kekenyangan')!
    var bellySurfaceZ = bellyZ + bellyRyFront;
    var rightArmPts = isFullBelly
      ? [
          [0.34, 0.74, 0.00],
          [0.45, 0.62, 0.05],
          [0.49, 0.48, 0.14],
          [0.38, 0.29, 0.38],
          [0.12, 0.23, bellySurfaceZ + 0.005]
        ]
      : [
          [0.34, 0.74, 0.00],
          [0.44, 0.60, 0.05],
          [0.46, 0.46, 0.10],
          [0.38, 0.22, 0.26],
          [0.26, 0.10, 0.40]
        ];
    var rightHandRot = isFullBelly ? [Math.PI * 0.44, Math.PI, -0.14] : [0.0, -Math.PI * 0.5, 0.0];

    // Left hand touches external intact throat ('tenggorokan haus') naturally from the side or rests on lap/table
    var leftArmPts = o.touchThroat
      ? [
          [-0.34, 0.74, 0.00],
          [-0.45, 0.62, 0.06],
          [-0.48, 0.50, 0.15],
          [-0.34, 0.74, 0.22],
          [-0.10, 0.97, 0.118]
        ]
      : [
          [-0.34, 0.74, 0.00],
          [-0.44, 0.60, 0.05],
          [-0.47, 0.46, 0.10],
          [-0.40, 0.22, 0.26],
          [-0.28, 0.08, 0.42]
        ];
    var leftHandRot = o.touchThroat ? [Math.PI * 0.38, -0.22, 0.48] : [0.0, -Math.PI * 0.5, 0.0];

    var armR = buildCurvedArm(rightArmPts, 2, rightHandRot);
    var armL = buildCurvedArm(leftArmPts, 2, leftHandRot);
    grp.add(armR, armL);

    // 4. Lower body / pants base (clean seated hips + bent thighs & calves so chair never pokes out weirdly!)
    if (seated) {
      var hipPelvis = new THREE.Mesh(
        loftSlices([
          { x: 0, y: -0.12, z: -0.06, rx: 0.35, ryTop: 0.14, ryBottom: 0.14, squareness: 0.24 },
          { x: 0, y: -0.12, z: 0.16, rx: 0.35, ryTop: 0.14, ryBottom: 0.14, squareness: 0.24 }
        ], { up: [0, 1, 0], tubularSegments: 12, radialSegments: 22, capEnds: true }),
        pantsMat
      );
      grp.add(hipPelvis);

      for (var ls = -1; ls <= 1; ls += 2) {
        var thigh = new THREE.Mesh(
          variableTube(
            [
              [ls * 0.17, -0.11, 0.04],
              [ls * 0.19, -0.11, 0.28],
              [ls * 0.20, -0.18, 0.40]
            ],
            [0.145, 0.128, 0.112],
            { tubularSegments: 16, radialSegments: 16, capEnds: true }
          ),
          pantsMat
        );
        thigh.castShadow = true;
        grp.add(thigh);
      }
    }

    grp.userData = {
      headPivot: headPivot,
      head: headGroup,
      torso: torso,
      armR: armR,
      armL: armL,
      leftEye: leftEye,
      rightEye: rightEye,
      lidPivots: [leftEye.upperLidPivot, rightEye.upperLidPivot],
      brows: brows
    };
    return grp;
  }

  /**
   * Double-pointed sharp bipyramidal monosodium urate needle crystal mesh.
   */
  function makeSharpNeedleMesh(len, rad, mat) {
    var THREE = window.THREE;
    var geo = new THREE.ConeGeometry(rad, len * 0.5, 6);
    var geo2 = new THREE.ConeGeometry(rad, len * 0.5, 6);
    geo.translate(0, len * 0.25, 0);
    geo2.rotateX(Math.PI);
    geo2.translate(0, -len * 0.25, 0);
    var grp = new THREE.Group();
    grp.add(new THREE.Mesh(geo, mat), new THREE.Mesh(geo2, mat));
    return grp;
  }

  /**
   * Studio-Grade Complete Human Lower Leg, Ankle, Heel, Arch & 5-Toe Foot (ZERO severed bloody stump, ZERO chopped half-foot slab!).
   * Supports: withPants (default true), swollenBigToe (red inflamed MTP-1 bunion), cutawayJoint (medial joint crystal window), withSock.
   */
  function legAndFoot3D(opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var skinHex = o.skinColor !== undefined ? o.skinColor : 0xdba07d;
    var pantsHex = o.pantsColor !== undefined ? o.pantsColor : 0x334155;
    var sockHex = o.sockColor !== undefined ? o.sockColor : 0xfbbf24;
    var withPants = o.withPants !== false;
    var swollen = Boolean(o.swollenBigToe);
    var cutaway = Boolean(o.cutawayJoint);
    var withSock = Boolean(o.withSock);

    var grp = new THREE.Group();
    var skinMat = organTissueMaterial(skinHex, { roughness: 0.46, clearcoat: 0.08, bumpScale: 0.004 });
    var nailMat = new THREE.MeshPhysicalMaterial({ color: 0xf9ded8, roughness: 0.24, clearcoat: 0.75 });
    var pantsMat = fabricKnitMaterial(pantsHex, { roughness: 0.82 });
    var pantsTrimMat = fabricKnitMaterial(new THREE.Color(pantsHex).offsetHSL(0, 0, 0.08).getHex(), { roughness: 0.80 });

    // 1. Sculpted Asymmetric Foot Body (Heel z=-0.56 -> Arch z=-0.06 -> Forefoot Ball z=+0.45, resting 100% flat on y=0!)
    var footGeo = loftSlices([
      { x: 0.00, y: 0.085, z: -0.56, rx: 0.135, ryTop: 0.095, ryBottom: 0.085, squareness: 0.18 },
      { x: 0.00, y: 0.105, z: -0.38, rx: 0.155, ryTop: 0.135, ryBottom: 0.105, squareness: 0.20 },
      { x: 0.01, y: 0.098, z: -0.12, rx: 0.152, ryTop: 0.118, ryBottom: 0.082, squareness: 0.18 },
      { x: 0.02, y: 0.074, z: 0.18,  rx: 0.198, ryTop: 0.085, ryBottom: 0.074, squareness: 0.24 },
      { x: 0.02, y: 0.056, z: 0.43,  rx: 0.222, ryTop: 0.062, ryBottom: 0.056, squareness: 0.28 }
    ], { up: [0, 1, 0], tubularSegments: 48, radialSegments: 36, capEnds: true });

    var fPos = footGeo.attributes.position;
    for (var fi = 0; fi < fPos.count; fi++) {
      var vx = fPos.getX(fi);
      var vy = fPos.getY(fi);
      var vz = fPos.getZ(fi);
      // Natural medial (+X big-toe) forward slant & plantar arch lift
      if (vz > 0.05) {
        var foreU = smoothstep(0.05, 0.45, vz);
        vz += (vx > 0 ? 0.035 : -0.055 * Math.min(1, Math.abs(vx) / 0.20)) * foreU;
      }
      // Guarantee flat heel & forefoot contact on y = 0.0 with natural medial plantar arch
      if (vy < 0.045) {
        var archZone = Math.exp(-Math.pow((vz + 0.05) / 0.19, 2)) * smoothstep(-0.05, 0.16, vx);
        var floorY = archZone * 0.024;
        if (vy < floorY) vy = floorY;
      }
      // Smooth organic MTP-1 swollen bunion bulge on medial (+X) big-toe joint when swollenBigToe=true
      if (swollen && vx > 0.04) {
        var swellW = Math.exp(-Math.pow((vz - 0.39) / 0.12, 2)) * Math.exp(-Math.pow((vy - 0.082) / 0.085, 2));
        vx += 0.046 * swellW;
        vy += 0.022 * swellW;
      }
      fPos.setXYZ(fi, vx, vy, vz);
    }
    footGeo.computeVertexNormals();

    var mainFootMat = withSock ? fabricKnitMaterial(sockHex, { roughness: 0.80 }) : skinMat;
    var footMesh = new THREE.Mesh(footGeo, mainFootMat);
    footMesh.castShadow = true;
    footMesh.receiveShadow = true;
    grp.add(footMesh);

    // 2. Seamless Ankle, Achilles & Lower Shin (blending smoothly into dorsal heel/talus + sculpted ankle malleolus width, ZERO separate marble!)
    var shinGeo = loftSlices([
      { x: 0.00, y: 0.06, z: -0.40, rx: 0.145, ryTop: 0.215, ryBottom: 0.172, squareness: 0.16 },
      { x: 0.00, y: 0.21, z: -0.38, rx: 0.156, ryTop: 0.148, ryBottom: 0.146, squareness: 0.18 },
      { x: 0.00, y: 0.30, z: -0.385, rx: 0.138, ryTop: 0.148, ryBottom: 0.152, squareness: 0.12 },
      { x: 0.00, y: 0.50, z: -0.39, rx: 0.160, ryTop: 0.158, ryBottom: 0.176, squareness: 0.12 },
      { x: 0.00, y: 0.74, z: -0.40, rx: 0.176, ryTop: 0.170, ryBottom: 0.188, squareness: 0.12 }
    ], { up: [0, 0, 1], tubularSegments: 36, radialSegments: 32, capEnds: true });
    var shinMesh = new THREE.Mesh(shinGeo, skinMat);
    shinMesh.castShadow = true;
    grp.add(shinMesh);

    if (withSock) {
      var sockUpper = new THREE.Mesh(
        loftSlices([
          { x: 0.00, y: 0.05, z: -0.40, rx: 0.156, ryTop: 0.222, ryBottom: 0.180, squareness: 0.16 },
          { x: 0.00, y: 0.22, z: -0.38, rx: 0.164, ryTop: 0.158, ryBottom: 0.155, squareness: 0.16 },
          { x: 0.00, y: 0.54, z: -0.39, rx: 0.172, ryTop: 0.170, ryBottom: 0.184, squareness: 0.14 }
        ], { up: [0, 0, 1], tubularSegments: 28, radialSegments: 32, capEnds: true }),
        mainFootMat
      );
      var sockHeelCup = new THREE.Mesh(new THREE.SphereGeometry(0.156, 20, 16), fabricKnitMaterial(0x1e3a8a, { roughness: 0.80 }));
      sockHeelCup.scale.set(0.96, 0.72, 1.05);
      sockHeelCup.position.set(0, 0.095, -0.45);
      var sockCuff = new THREE.Mesh(new THREE.TorusGeometry(0.170, 0.024, 12, 32), fabricKnitMaterial(0x1e3a8a, { roughness: 0.80 }));
      sockCuff.rotation.x = Math.PI * 0.5;
      sockCuff.position.set(0, 0.53, -0.39);
      grp.add(sockUpper, sockHeelCup, sockCuff);
    }

    // 3. Cozy Pajama / Trouser Pants Cuff covering upper shin (eliminates creepy butchered raw-meat leg stump!)
    if (withPants) {
      var pantsLeg = new THREE.Mesh(
        loftSlices([
          { x: 0, y: 0.62, z: -0.395, rx: 0.215, ryTop: 0.210, ryBottom: 0.220, squareness: 0.18 },
          { x: 0, y: 0.88, z: -0.405, rx: 0.232, ryTop: 0.225, ryBottom: 0.235, squareness: 0.18 },
          { x: 0, y: 1.16, z: -0.415, rx: 0.245, ryTop: 0.238, ryBottom: 0.245, squareness: 0.18 }
        ], { up: [0, 0, 1], tubularSegments: 20, radialSegments: 30, capEnds: true }),
        pantsMat
      );
      pantsLeg.castShadow = true;
      var pantsHem = new THREE.Mesh(new THREE.TorusGeometry(0.212, 0.026, 12, 34), pantsTrimMat);
      pantsHem.rotation.x = Math.PI * 0.5;
      pantsHem.position.set(0, 0.63, -0.395);
      grp.add(pantsLeg, pantsHem);
    }

    // 4. 5 Anatomically Graduated Sculpted Toes + Flush Pearl Toenails (or unified rounded sock toe-box when withSock=true!)
    if (withSock) {
      var sockToeCap = new THREE.Mesh(
        loftSlices([
          { x: 0.02, y: 0.056, z: 0.36, rx: 0.224, ryTop: 0.066, ryBottom: 0.056, squareness: 0.26 },
          { x: 0.04, y: 0.054, z: 0.56, rx: 0.198, ryTop: 0.064, ryBottom: 0.054, squareness: 0.22 },
          { x: 0.06, y: 0.048, z: 0.72, rx: 0.125, ryTop: 0.054, ryBottom: 0.048, squareness: 0.14 }
        ], { up: [0, 1, 0], tubularSegments: 22, radialSegments: 28, capEnds: true }),
        fabricKnitMaterial(0x1e3a8a, { roughness: 0.80 })
      );
      sockToeCap.castShadow = true;
      grp.add(sockToeCap);
    } else {
      var toeSpecs = [
        { x: 0.152, z0: 0.42, z1: 0.72, r0: 0.068, r1: 0.062, nailW: 0.072, nailL: 0.068 },
        { x: 0.056, z0: 0.43, z1: 0.69, r0: 0.044, r1: 0.039, nailW: 0.046, nailL: 0.044 },
        { x: -0.022, z0: 0.41, z1: 0.65, r0: 0.041, r1: 0.036, nailW: 0.042, nailL: 0.040 },
        { x: -0.096, z0: 0.38, z1: 0.59, r0: 0.038, r1: 0.034, nailW: 0.038, nailL: 0.036 },
        { x: -0.164, z0: 0.34, z1: 0.52, r0: 0.035, r1: 0.031, nailW: 0.033, nailL: 0.032 }
      ];
      for (var ti = 0; ti < toeSpecs.length; ti++) {
        var ts = toeSpecs[ti];
        var midZ = (ts.z0 + ts.z1) * 0.5;
        var toeMesh = new THREE.Mesh(
          variableTube(
            [
              [ts.x, ts.r0 * 0.96, ts.z0],
              [ts.x, ts.r0 * 1.02, midZ],
              [ts.x, ts.r1 * 0.92, ts.z1]
            ],
            [ts.r0, ts.r0 * 0.92, ts.r1],
            { tubularSegments: 16, radialSegments: 18, capEnds: true }
          ),
          mainFootMat
        );
        toeMesh.castShadow = true;
        grp.add(toeMesh);

        var nail = new THREE.Mesh(new THREE.SphereGeometry(0.5, 14, 10, 0, Math.PI * 2, 0, Math.PI * 0.45), nailMat);
        nail.scale.set(ts.nailW, 0.016, ts.nailL);
        nail.position.set(ts.x, ts.r1 * 1.72, ts.z1 - ts.nailL * 0.48);
        nail.rotation.x = 0.14;
        grp.add(nail);
      }
    }

    // 5. Glowing Angry Red Inflamed MTP-1 Big-Toe Swelling Overlay + Pain Pulse Rings (when swollenBigToe=true)
    var swellMat = null;
    var pulseRings = [];
    if (swollen && !withSock) {
      swellMat = new THREE.MeshPhysicalMaterial({
        color: 0xdc2626,
        emissive: 0xb91c1c,
        emissiveIntensity: 0.55,
        roughness: 0.32,
        clearcoat: 0.45,
        transparent: true,
        opacity: cutaway ? 0.42 : 0.76,
        depthWrite: false
      });
      var swellPatch = new THREE.Mesh(new THREE.SphereGeometry(0.115, 24, 20), swellMat);
      swellPatch.scale.set(0.86, 0.76, 1.32);
      swellPatch.position.set(0.188, 0.088, 0.395);
      swellPatch.renderOrder = 3;
      grp.add(swellPatch);

      if (o.withPulseRings !== false) {
        for (var pri = 0; pri < 2; pri++) {
          var pRing = new THREE.Mesh(
            new THREE.RingGeometry(0.11 + pri * 0.05, 0.132 + pri * 0.05, 32),
            new THREE.MeshBasicMaterial({ color: 0xf87171, transparent: true, opacity: 0.55 - pri * 0.2, side: THREE.DoubleSide, depthWrite: false })
          );
          pRing.position.set(0.245, 0.105, 0.40);
          pRing.rotation.y = Math.PI * 0.46;
          pRing.rotation.x = -0.22; // Angled slightly upward so it NEVER clips into floor y=0!
          pRing.renderOrder = 5;
          grp.add(pRing);
          pulseRings.push(pRing);
        }
      }
    }

    // 6. Recessed Medial MTP-1 Joint Cutaway Window w/ Cartilage Bone Heads & Urate Needle Crystals (when cutawayJoint=true)
    var jointNeedles = [];
    if (cutaway && !withSock) {
      var winGrp = new THREE.Group();
      winGrp.position.set(0.205, 0.086, 0.395);
      winGrp.rotation.y = 0.14;

      var rim = new THREE.Mesh(
        new THREE.TorusGeometry(0.082, 0.013, 12, 28),
        organTissueMaterial(0xfbbf24, { roughness: 0.52 })
      );
      rim.rotation.y = Math.PI * 0.5;
      rim.scale.set(1.42, 0.72, 1.0);
      winGrp.add(rim);

      var cavity = new THREE.Mesh(
        new THREE.SphereGeometry(0.076, 20, 16),
        organTissueMaterial(0x7f1d1d, { roughness: 0.45 })
      );
      cavity.scale.set(0.32, 0.68, 1.36);
      cavity.position.x = -0.012;
      winGrp.add(cavity);

      var boneMat = new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.36 });
      var cartMat = new THREE.MeshPhysicalMaterial({ color: 0x7dd3fc, roughness: 0.18, clearcoat: 0.85 });

      // Proximal & distal bone heads inside the MTP-1 joint pocket
      for (var bDir = -1; bDir <= 1; bDir += 2) {
        var bShaft = new THREE.Mesh(new THREE.CylinderGeometry(0.022, 0.017, 0.075, 14), boneMat);
        bShaft.rotation.x = Math.PI * 0.5;
        bShaft.position.set(-0.004, 0, bDir * 0.056);
        var bCap = new THREE.Mesh(new THREE.SphereGeometry(0.026, 16, 14), cartMat);
        bCap.scale.set(0.85, 0.85, 0.75);
        bCap.position.set(-0.002, 0, bDir * 0.020);
        winGrp.add(bShaft, bCap);
      }

      var needleMat = new THREE.MeshStandardMaterial({ color: 0xfef3c7, emissive: 0xf59e0b, emissiveIntensity: 0.45, roughness: 0.18 });
      for (var ni = 0; ni < 16; ni++) {
        var angN = (ni / 16) * Math.PI * 2;
        var nd = makeSharpNeedleMesh(0.036 + (ni % 3) * 0.008, 0.0032, needleMat);
        nd.position.set(0.006, Math.sin(angN) * 0.022, Math.cos(angN) * 0.016);
        nd.rotation.set(angN * 0.7, 0.4, (ni % 5) * 0.55 - 1.1);
        winGrp.add(nd);
        jointNeedles.push(nd);
      }
      grp.add(winGrp);
    }

    grp.userData = {
      footMesh: footMesh,
      swellMat: swellMat,
      pulseRings: pulseRings,
      jointNeedles: jointNeedles,
      bigToeJointPos: new THREE.Vector3(0.185, 0.092, 0.395)
    };
    return grp;
  }

  /**
   * Studio-Grade Flexed Human Thigh–Knee–Calf Joint w/ Patella, Shorts Cuff, Cutaway Cartilage/Meniscus & Sharp Urate Needles
   * (NEVER a straight vertical PVC bamboo tube!).
   */
  function kneeJoint3D(opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var skinHex = o.skinColor !== undefined ? o.skinColor : 0xdba07d;
    var pantsHex = o.pantsColor !== undefined ? o.pantsColor : 0x334155;
    var grp = new THREE.Group();

    var skinMat = organTissueMaterial(skinHex, { roughness: 0.46, clearcoat: 0.08, bumpScale: 0.004 });
    var pantsMat = fabricKnitMaterial(pantsHex, { roughness: 0.82 });

    // Natural ~32-degree flexed leg contour: Thigh -> Prominent Patella Knee -> Sculpted Gastrocnemius Calf
    var legGeo = loftSlices([
      { x: 0.00, y: 0.00, z: -0.18, rx: 0.132, ryTop: 0.138, ryBottom: 0.138, squareness: 0.12 },
      { x: 0.00, y: 0.28, z: -0.10, rx: 0.168, ryTop: 0.155, ryBottom: 0.195, squareness: 0.12 },
      { x: 0.00, y: 0.56, z: 0.08,  rx: 0.174, ryTop: 0.195, ryBottom: 0.155, squareness: 0.16 },
      { x: 0.00, y: 0.84, z: -0.09, rx: 0.198, ryTop: 0.198, ryBottom: 0.188, squareness: 0.14 },
      { x: 0.00, y: 1.12, z: -0.26, rx: 0.220, ryTop: 0.215, ryBottom: 0.210, squareness: 0.14 }
    ], { up: [0, 0, 1], tubularSegments: 48, radialSegments: 34, capEnds: true });
    var legMesh = new THREE.Mesh(legGeo, skinMat);
    legMesh.castShadow = true;
    grp.add(legMesh);

    // Shorts / Trouser cuff at top of thigh + subtle ankle sock band at bottom (zero butchered raw-meat ends!)
    var topShorts = new THREE.Mesh(
      loftSlices([
        { x: 0, y: 0.94, z: -0.15, rx: 0.232, ryTop: 0.228, ryBottom: 0.222, squareness: 0.18 },
        { x: 0, y: 1.20, z: -0.31, rx: 0.252, ryTop: 0.246, ryBottom: 0.240, squareness: 0.18 }
      ], { up: [0, 0, 1], tubularSegments: 16, radialSegments: 28, capEnds: true }),
      pantsMat
    );
    var botBand = new THREE.Mesh(
      loftSlices([
        { x: 0, y: -0.04, z: -0.19, rx: 0.145, ryTop: 0.150, ryBottom: 0.150, squareness: 0.16 },
        { x: 0, y: 0.12,  z: -0.15, rx: 0.152, ryTop: 0.156, ryBottom: 0.156, squareness: 0.16 }
      ], { up: [0, 0, 1], tubularSegments: 12, radialSegments: 26, capEnds: true }),
      pantsMat
    );
    grp.add(topShorts, botBand);

    // Anterior Patella Kneecap bulge
    var patellaCap = new THREE.Mesh(new THREE.SphereGeometry(0.088, 20, 16), skinMat);
    patellaCap.scale.set(0.95, 1.12, 0.65);
    patellaCap.position.set(-0.02, 0.58, 0.225);
    grp.add(patellaCap);

    // 3/4 Anterior-Medial Knee Cutaway Window revealing Femur Condyle, Tibial Plateau, Blue Meniscus & Sharp Urate Needles
    var cutWin = new THREE.Group();
    cutWin.position.set(0.145, 0.56, 0.135);
    cutWin.rotation.y = 0.55;

    var rim = new THREE.Mesh(
      new THREE.TorusGeometry(0.148, 0.018, 14, 34),
      organTissueMaterial(0xfbbf24, { roughness: 0.50 })
    );
    rim.scale.set(0.78, 1.28, 1.0);
    cutWin.add(rim);

    var cavity = new THREE.Mesh(
      new THREE.SphereGeometry(0.142, 24, 18),
      organTissueMaterial(0x7f1d1d, { roughness: 0.44 })
    );
    cavity.scale.set(0.74, 1.24, 0.36);
    cavity.position.z = -0.015;
    cutWin.add(cavity);

    var boneMat = new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.34 });
    var cartMat = new THREE.MeshPhysicalMaterial({ color: 0x7dd3fc, roughness: 0.16, clearcoat: 0.88 });
    var meniscusMat = new THREE.MeshPhysicalMaterial({ color: 0x38bdf8, roughness: 0.20, clearcoat: 0.80 });

    var femurShaft = new THREE.Mesh(new THREE.CylinderGeometry(0.040, 0.052, 0.13, 18), boneMat);
    femurShaft.position.set(0, 0.088, 0.005);
    femurShaft.rotation.x = 0.22;
    var femurCondyle = new THREE.Mesh(new THREE.SphereGeometry(0.056, 20, 16), cartMat);
    femurCondyle.scale.set(1.12, 0.82, 0.85);
    femurCondyle.position.set(0, 0.036, 0.014);

    var tibiaShaft = new THREE.Mesh(new THREE.CylinderGeometry(0.050, 0.038, 0.13, 18), boneMat);
    tibiaShaft.position.set(0, -0.088, 0.002);
    tibiaShaft.rotation.x = -0.18;
    var meniscus = new THREE.Mesh(new THREE.CylinderGeometry(0.058, 0.055, 0.022, 22), meniscusMat);
    meniscus.position.set(0, -0.022, 0.014);

    cutWin.add(femurShaft, femurCondyle, tibiaShaft, meniscus);

    var needleMat = new THREE.MeshStandardMaterial({ color: 0xfef3c7, emissive: 0xf59e0b, emissiveIntensity: 0.52, roughness: 0.16 });
    var needles = [];
    for (var kn = 0; kn < 22; kn++) {
      var angK = (kn / 22) * Math.PI * 2;
      var nd = makeSharpNeedleMesh(0.052 + (kn % 3) * 0.012, 0.0042, needleMat);
      nd.position.set(Math.cos(angK) * 0.044, (kn % 3 - 1) * 0.008 + 0.004, 0.024 + Math.sin(angK) * 0.015);
      nd.rotation.set(0.3, angK * 0.4, Math.PI * 0.35 + (kn % 5) * 0.28);
      cutWin.add(nd);
      needles.push(nd);
    }
    grp.add(cutWin);

    // Optional Crepitus Acoustic Sound Arcs ('dan lutut ikut kaku berbunyi')
    var crepitusArcs = [];
    if (o.crepitusArcs !== false) {
      for (var ai = 0; ai < 3; ai++) {
        var arcR = 0.18 + ai * 0.075;
        var arcMat = new THREE.MeshBasicMaterial({
          color: ai === 1 ? 0xf97316 : 0xfacc15,
          transparent: true,
          opacity: 0.85 - ai * 0.20,
          side: THREE.DoubleSide
        });
        var arcMesh = new THREE.Mesh(new THREE.RingGeometry(arcR, arcR + 0.018, 28, 1, -0.58, 1.16), arcMat);
        arcMesh.position.set(0.24, 0.56, 0.16);
        grp.add(arcMesh);
        crepitusArcs.push(arcMesh);
      }
    }

    grp.userData = {
      cutWin: cutWin,
      needles: needles,
      crepitusArcs: crepitusArcs
    };
    return grp;
  }

  /**
   * Studio-Grade Long-Sleeved Forearm + Sculpted 5-Finger Human Hand (ZERO severed floating spider-claw wrist!).
   * Default pose 'massage_press' angles palm & thumb tangentially so thumb & fingers rub/press naturally along a joint.
   */
  function hand3D(opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var skinHex = o.skinColor !== undefined ? o.skinColor : 0xdba07d;
    var sleeveHex = o.sleeveColor !== undefined ? o.sleeveColor : 0x1e3a8a;

    var grp = new THREE.Group();
    var skinMat = organTissueMaterial(skinHex, { roughness: 0.45, clearcoat: 0.08, bumpScale: 0.004 });
    var nailMat = new THREE.MeshPhysicalMaterial({ color: 0xf9ded8, roughness: 0.24, clearcoat: 0.75 });
    var sleeveMat = fabricKnitMaterial(sleeveHex, { roughness: 0.80 });
    var cuffMat = fabricKnitMaterial(new THREE.Color(sleeveHex).offsetHSL(0, 0, 0.08).getHex(), { roughness: 0.78 });

    // Origin (0, 0, 0) is right at the tangential thumb/index massage contact pad!
    // Rotated 3/4 toward camera so broad dorsal hand, all 5 fingers, thumb & flush sleeve cuff read clearly!
    var wristGrp = new THREE.Group();
    wristGrp.position.set(-0.14, 0.08, 0.02);
    wristGrp.rotation.set(0.52, -0.22, -0.22);
    grp.add(wristGrp);

    // 1. Long-Sleeved Clothed Forearm + Seamless Overlapping Cuff + Skin Wrist (ZERO floating ring!)
    var sleeveMesh = new THREE.Mesh(
      variableTube(
        [[-0.86, 0.22, -0.10], [-0.50, 0.12, -0.05], [-0.18, 0.04, -0.01]],
        [0.132, 0.114, 0.098],
        { tubularSegments: 22, radialSegments: 20, capEnds: true }
      ),
      sleeveMat
    );
    sleeveMesh.castShadow = true;

    var wristSkin = new THREE.Mesh(
      variableTube(
        [[-0.20, 0.042, -0.01], [-0.08, 0.018, 0.0], [0.02, 0.008, 0.0]],
        [0.074, 0.070, 0.074],
        { tubularSegments: 16, radialSegments: 18, capEnds: true }
      ),
      skinMat
    );
    wristGrp.add(sleeveMesh, wristSkin);

    // 2. Broad Curved Metacarpal Palm + Fleshy Thumb Thenar Muscle Pad
    var palmMesh = new THREE.Mesh(
      loftSlices([
        { x: -0.01, y: 0.012, z: 0.00, rx: 0.076, ryTop: 0.036, ryBottom: 0.032, squareness: 0.26 },
        { x: 0.08,  y: 0.006, z: 0.00, rx: 0.092, ryTop: 0.034, ryBottom: 0.030, squareness: 0.30 },
        { x: 0.16,  y: -0.004, z: 0.00, rx: 0.086, ryTop: 0.028, ryBottom: 0.026, squareness: 0.28 }
      ], { up: [0, 1, 0], tubularSegments: 20, radialSegments: 24, capEnds: true }),
      skinMat
    );
    palmMesh.castShadow = true;
    wristGrp.add(palmMesh);

    var thenarPad = new THREE.Mesh(new THREE.SphereGeometry(0.046, 16, 14), skinMat);
    thenarPad.scale.set(1.35, 0.72, 0.95);
    thenarPad.position.set(0.055, -0.012, 0.058);
    wristGrp.add(thenarPad);

    // 3. 4 Gently Curved Multi-Jointed Fingers resting naturally side-by-side (tangential massage posture, NOT spider claws!)
    var fSpecs = [
      { z: 0.058, len: 0.145, r0: 0.022, drop: 0.038 },
      { z: 0.020, len: 0.158, r0: 0.023, drop: 0.042 },
      { z: -0.018, len: 0.148, r0: 0.021, drop: 0.044 },
      { z: -0.054, len: 0.122, r0: 0.018, drop: 0.046 }
    ];
    for (var fi = 0; fi < fSpecs.length; fi++) {
      var fs = fSpecs[fi];
      var fPts = [
        [0.15, -0.002, fs.z],
        [0.15 + fs.len * 0.42, -fs.drop * 0.32, fs.z],
        [0.15 + fs.len * 0.76, -fs.drop * 0.72, fs.z],
        [0.15 + fs.len, -fs.drop, fs.z]
      ];
      var fMesh = new THREE.Mesh(
        variableTube(fPts, [fs.r0, fs.r0 * 0.88, fs.r0 * 0.78, fs.r0 * 0.68], { tubularSegments: 18, radialSegments: 14, capEnds: true }),
        skinMat
      );
      fMesh.castShadow = true;
      wristGrp.add(fMesh);

      var fn = new THREE.Mesh(new THREE.SphereGeometry(0.5, 12, 8, 0, Math.PI * 2, 0, Math.PI * 0.45), nailMat);
      fn.scale.set(fs.r0 * 1.35, 0.008, fs.r0 * 1.18);
      fn.position.set(0.15 + fs.len * 0.92, -fs.drop * 0.88 + fs.r0 * 0.68, fs.z);
      fn.rotation.z = -0.32;
      wristGrp.add(fn);
    }

    // 4. Sculpted 2-Jointed Massaging Thumb pressing tangentially forward-down onto contact zone
    var thumbPts = [
      [0.05, -0.012, 0.062],
      [0.10, -0.036, 0.098],
      [0.155, -0.052, 0.108]
    ];
    var thumbMesh = new THREE.Mesh(
      variableTube(thumbPts, [0.030, 0.025, 0.022], { tubularSegments: 16, radialSegments: 14, capEnds: true }),
      skinMat
    );
    thumbMesh.castShadow = true;
    var tNail = new THREE.Mesh(new THREE.SphereGeometry(0.5, 12, 8, 0, Math.PI * 2, 0, Math.PI * 0.45), nailMat);
    tNail.scale.set(0.028, 0.009, 0.024);
    tNail.position.set(0.146, -0.034, 0.110);
    tNail.rotation.set(0.22, 0, -0.25);
    wristGrp.add(thumbMesh, tNail);

    return grp;
  }

  /**
   * Hero 3D Macro Magnifying Lens Cutaway Callout (radius ~0.62 -> 1.24 world units wide!).
   * Built-in modes:
   *  - 'crystal_scrape': Macro joint compression showing 30 sharp urate needle crystals visibly scraping & sparking red into blue cartilage!
   *  - 'crystal_cluster': Macro cluster of sharp white-gold needle crystals inside inflamed red joint cleft.
   *  - 'thermal_crystallize': Dissolved warm urate spheres cooling blue & snapping into sharp needle crystals.
   *  - 'healthy_joint': Pristine crystal-free smooth blue cartilage bone heads gliding cleanly (< 6.0 mg/dL).
   */
  function magnifierCutaway3D(opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var rad = o.radius || 0.60;
    var mode = String(o.mode || 'crystal_scrape').toLowerCase();
    var isDanger = mode === 'crystal_scrape' || mode === 'crystal_cluster';
    var rimColor = o.rimColor !== undefined ? o.rimColor : (isDanger ? 0xf87171 : 0x38bdf8);

    var root = new THREE.Group();
    var lensPos = o.lensPos || o.position || [0, 0.62, 0.10];
    var targetPos = o.targetPos || o.target || [0, -0.22, 0.25];

    // Leader callout line + anchor ring connecting macro lens straight to the exact anatomical joint below
    var leaderMat = new THREE.MeshStandardMaterial({
      color: rimColor,
      emissive: rimColor,
      emissiveIntensity: 0.55,
      roughness: 0.25
    });
    var dx = targetPos[0] - lensPos[0];
    var dy = targetPos[1] - lensPos[1];
    var dist = Math.max(0.01, Math.hypot(dx, dy));
    var edgeX = lensPos[0] + (dx / dist) * rad;
    var edgeY = lensPos[1] + (dy / dist) * rad;
    var midX = (edgeX + targetPos[0]) * 0.5 + (dx >= 0 ? -0.05 : 0.05);
    var midY = (edgeY + targetPos[1]) * 0.5;
    var leaderTube = new THREE.Mesh(
      variableTube(
        [[edgeX, edgeY, lensPos[2]], [midX, midY, (lensPos[2] + targetPos[2]) * 0.5], [targetPos[0], targetPos[1], targetPos[2]]],
        [0.014, 0.011, 0.009],
        { tubularSegments: 18, radialSegments: 10, capEnds: true }
      ),
      leaderMat
    );
    var targetAnchor = new THREE.Mesh(new THREE.TorusGeometry(0.055, 0.011, 10, 24), leaderMat);
    targetAnchor.position.set(targetPos[0], targetPos[1], targetPos[2]);
    root.add(leaderTube, targetAnchor);

    // Macro Lens Housing at lensPos
    var lensGrp = new THREE.Group();
    lensGrp.position.set(lensPos[0], lensPos[1], lensPos[2]);
    root.add(lensGrp);

    var backChamber = new THREE.Mesh(
      new THREE.CylinderGeometry(rad * 0.97, rad * 0.97, 0.14, 48),
      new THREE.MeshStandardMaterial({
        color: isDanger ? 0x26080c : 0x081c28,
        roughness: 0.72
      })
    );
    backChamber.rotation.x = Math.PI * 0.5;
    backChamber.position.z = -0.08;
    lensGrp.add(backChamber);

    // Inflamed red or healthy teal synovial capsule lining inside macro chamber
    var synLining = new THREE.Mesh(
      new THREE.TorusGeometry(rad * 0.87, rad * 0.085, 16, 44),
      organTissueMaterial(isDanger ? 0x991b1b : 0x0f766e, { roughness: 0.42 })
    );
    synLining.position.z = -0.02;
    lensGrp.add(synLining);

    var outerBezel = new THREE.Mesh(
      new THREE.TorusGeometry(rad, 0.036, 18, 52),
      satinMetal(rimColor, { roughness: 0.24, metalness: 0.78 })
    );
    var innerRim = new THREE.Mesh(
      new THREE.TorusGeometry(rad * 0.94, 0.010, 12, 48),
      new THREE.MeshBasicMaterial({ color: isDanger ? 0xfca5a5 : 0xbae6fd })
    );
    innerRim.position.z = 0.025;
    lensGrp.add(outerBezel, innerRim);

    // Macro Joint Interior: Flared Anatomical Bone Epiphyses Seamlessly Fused Into Glossy Blue Hyaline Cartilage Caps (ZERO air gap!)
    var boneMat = new THREE.MeshStandardMaterial({ color: 0xf1f5f9, roughness: 0.36 });
    var cartMat = new THREE.MeshPhysicalMaterial({
      color: mode === 'healthy_joint' ? 0x67e8f9 : 0x7dd3fc,
      roughness: 0.14,
      clearcoat: 0.92
    });

    var upperBoneGrp = new THREE.Group();
    var uShaft = new THREE.Mesh(
      loftSlices([
        { x: -0.04, y: rad * 0.84, z: 0, rx: 0.16, ry: 0.10, squareness: 0.14 },
        { x: -0.02, y: rad * 0.54, z: 0, rx: 0.21, ry: 0.11, squareness: 0.16 },
        { x: -0.01, y: rad * 0.26, z: 0.005, rx: 0.29, ry: 0.13, squareness: 0.20 }
      ], { up: [0, 0, 1], tubularSegments: 22, radialSegments: 28 }),
      boneMat
    );
    var uCart = new THREE.Mesh(new THREE.SphereGeometry(0.292, 28, 20), cartMat);
    uCart.scale.set(1.04, 0.42, 0.48);
    uCart.position.set(-0.01, rad * 0.24, 0.012);
    upperBoneGrp.add(uShaft, uCart);

    var lowerBoneGrp = new THREE.Group();
    var lShaft = new THREE.Mesh(
      loftSlices([
        { x: 0.04, y: -rad * 0.84, z: 0, rx: 0.17, ry: 0.10, squareness: 0.14 },
        { x: 0.02, y: -rad * 0.54, z: 0, rx: 0.22, ry: 0.11, squareness: 0.16 },
        { x: 0.01, y: -rad * 0.26, z: 0.005, rx: 0.30, ry: 0.13, squareness: 0.20 }
      ], { up: [0, 0, 1], tubularSegments: 22, radialSegments: 28 }),
      boneMat
    );
    var lCart = new THREE.Mesh(new THREE.SphereGeometry(0.302, 28, 20), cartMat);
    lCart.scale.set(1.04, 0.42, 0.48);
    lCart.position.set(0.01, -rad * 0.24, 0.012);
    lowerBoneGrp.add(lShaft, lCart);

    lensGrp.add(upperBoneGrp, lowerBoneGrp);

    // Macro Sharp Needle Crystals, Red Cartilage Scrape Grooves & Friction Sparks
    var needleGrp = new THREE.Group();
    lensGrp.add(needleGrp);
    var needles = [];
    var droplets = [];
    var sparks = [];
    var scrapeGrooveMat = null;

    var needleMat = new THREE.MeshStandardMaterial({
      color: 0xfffbeb,
      emissive: 0xf59e0b,
      emissiveIntensity: 0.55,
      roughness: 0.14,
      metalness: 0.12
    });

    if (mode === 'crystal_scrape' || mode === 'crystal_cluster' || mode === 'thermal_crystallize') {
      var nCount = 28;
      for (var ni = 0; ni < nCount; ni++) {
        var uN = ni / (nCount - 1);
        var nx = -0.34 + uN * 0.68 + Math.sin(ni * 2.3) * 0.04;
        var ny = Math.cos(ni * 3.1) * 0.065;
        var nz = 0.03 + (ni % 3) * 0.014;
        var nLen = (0.14 + (ni % 4) * 0.026) * (rad / 0.60);
        var nd = makeSharpNeedleMesh(nLen, 0.0115 * (rad / 0.60), needleMat);
        nd.position.set(nx * (rad / 0.60), ny * (rad / 0.60), nz);
        nd.rotation.z = (Math.sin(ni * 1.9) * 0.85) + (ni % 2 === 0 ? 0.25 : -0.25);
        nd.rotation.x = Math.cos(ni * 1.7) * 0.25;
        needleGrp.add(nd);
        needles.push({ mesh: nd, baseX: nd.position.x, baseY: nd.position.y, baseRotZ: nd.rotation.z });

        if (mode === 'thermal_crystallize' && ni % 2 === 0) {
          var dropMat = new THREE.MeshStandardMaterial({ color: 0xf97316, emissive: 0xea580c, emissiveIntensity: 0.55, roughness: 0.2 });
          var dr = new THREE.Mesh(new THREE.SphereGeometry(0.024 * (rad / 0.60), 12, 10), dropMat);
          dr.position.copy(nd.position);
          lensGrp.add(dr);
          droplets.push({ mesh: dr, mat: dropMat });
        }
      }
    }

    if (mode === 'crystal_scrape') {
      // Vivid glowing crimson scrape damage grooves right across the blue lower & upper cartilage surfaces!
      scrapeGrooveMat = new THREE.MeshStandardMaterial({
        color: 0xfef2f2,
        emissive: 0xef4444,
        emissiveIntensity: 1.35,
        roughness: 0.25
      });
      for (var gi = 0; gi < 5; gi++) {
        var gx = (-0.22 + gi * 0.11) * (rad / 0.60);
        var grooveL = new THREE.Mesh(
          variableTube([[gx - 0.04, -rad * 0.145, 0.065], [gx + 0.045, -rad * 0.138, 0.072]], [0.009, 0.005], { tubularSegments: 10, radialSegments: 8, capEnds: true }),
          scrapeGrooveMat
        );
        var grooveU = new THREE.Mesh(
          variableTube([[gx - 0.035, rad * 0.142, 0.065], [gx + 0.04, rad * 0.136, 0.072]], [0.008, 0.005], { tubularSegments: 10, radialSegments: 8, capEnds: true }),
          scrapeGrooveMat
        );
        lensGrp.add(grooveL, grooveU);
      }

      var sparkMat = new THREE.MeshBasicMaterial({ color: 0xfef08a });
      for (var si = 0; si < 14; si++) {
        var sp = new THREE.Mesh(new THREE.SphereGeometry(0.015 * (rad / 0.60), 8, 8), si % 2 === 0 ? sparkMat : new THREE.MeshBasicMaterial({ color: 0xef4444 }));
        sp.position.set((-0.26 + (si / 13) * 0.52) * (rad / 0.60), (si % 2 === 0 ? -1 : 1) * rad * 0.13, 0.08);
        lensGrp.add(sp);
        sparks.push({ mesh: sp, baseX: sp.position.x, baseY: sp.position.y, phase: si * 0.45 });
      }
    }

    root.userData = {
      lensGrp: lensGrp,
      upperBoneGrp: upperBoneGrp,
      lowerBoneGrp: lowerBoneGrp,
      needleGrp: needleGrp,
      needles: needles,
      droplets: droplets,
      sparks: sparks,
      scrapeGrooveMat: scrapeGrooveMat,
      animateScrape: function (pressAmt, rubShift, t) {
        var pAmt = Math.max(0, Math.min(1, pressAmt));
        upperBoneGrp.position.y = -pAmt * rad * 0.095;
        upperBoneGrp.position.x = rubShift * 0.065;
        lowerBoneGrp.position.y = pAmt * rad * 0.045;
        needleGrp.position.x = rubShift * 0.055;
        for (var i = 0; i < needles.length; i++) {
          needles[i].mesh.rotation.z = needles[i].baseRotZ + rubShift * 0.26;
        }
        if (scrapeGrooveMat) {
          scrapeGrooveMat.emissiveIntensity = 0.85 + pAmt * 1.15;
        }
        for (var s = 0; s < sparks.length; s++) {
          var spk = sparks[s];
          var burst = Math.abs(Math.sin(t * 7.0 + spk.phase)) * pAmt;
          spk.mesh.position.x = spk.baseX + rubShift * 0.08;
          spk.mesh.position.y = spk.baseY + Math.sin(t * 9.0 + spk.phase) * 0.025;
          spk.mesh.scale.setScalar(0.35 + burst * 1.15);
        }
      },
      animateThermal: function (coolProgress) {
        var cp = Math.max(0, Math.min(1, coolProgress));
        for (var i = 0; i < needles.length; i++) {
          needles[i].mesh.scale.setScalar(0.15 + smoothstep(0.25, 0.90, cp) * 0.95);
        }
        for (var d = 0; d < droplets.length; d++) {
          droplets[d].mesh.scale.setScalar(Math.max(0.05, 1.0 - smoothstep(0.20, 0.80, cp)));
          droplets[d].mat.color.setHSL(0.08 + cp * 0.48, 0.85, 0.56);
          droplets[d].mat.emissive.setHSL(0.06 + cp * 0.50, 0.80, 0.35);
        }
      }
    };
    return root;
  }

  /**
   * Universal Parametric Internal Human Organ Master-Builder (9 Core Medical Sub-Topics in 1 Call!):
   * 'heart' | 'stomach' | 'liver' | 'kidney' | 'lungs' | 'blood_vessel' | 'tooth' | 'spine' | 'skin_follicle'
   */
  function organModel3D(type, opts) {
    var THREE = window.THREE;
    var isObjArg = type && typeof type === 'object';
    var o = isObjArg ? type : (opts || {});
    var kind = String((isObjArg ? type.type : type) || 'heart').toLowerCase();
    var grp = new THREE.Group();

    if (kind === 'heart') {
      var muscleMat = organTissueMaterial(0xb91c1c, { roughness: 0.32, clearcoat: 0.65 });
      var veinMat = organTissueMaterial(0x1d4ed8, { roughness: 0.36 });
      var aortaMat = organTissueMaterial(0xdc2626, { roughness: 0.30 });
      var body = new THREE.Mesh(
        loftSlices([
          { x: 0.10, y: -0.48, z: 0.06, rx: 0.10, ry: 0.09 },
          { x: 0.04, y: -0.18, z: 0.03, rx: 0.34, ry: 0.28, squareness: 0.14 },
          { x: -0.02, y: 0.18, z: 0.00, rx: 0.38, ry: 0.30, squareness: 0.18 },
          { x: -0.04, y: 0.40, z: -0.02, rx: 0.24, ry: 0.20 }
        ], { up: [0, 0, 1], tubularSegments: 36, radialSegments: 30 }),
        muscleMat
      );
      var aorta = new THREE.Mesh(
        variableTube([[-0.04, 0.34, 0.02], [-0.02, 0.62, 0.02], [0.16, 0.68, -0.04], [0.22, 0.36, -0.12]], [0.105, 0.098, 0.090, 0.082], { tubularSegments: 26, radialSegments: 18, capEnds: true }),
        aortaMat
      );
      var venaCava = new THREE.Mesh(
        variableTube([[-0.22, 0.28, -0.04], [-0.24, 0.66, -0.06]], [0.075, 0.070], { tubularSegments: 14, radialSegments: 14, capEnds: true }),
        veinMat
      );
      var coronary = new THREE.Mesh(
        variableTube([[-0.02, 0.24, 0.29], [0.05, -0.04, 0.28], [0.10, -0.32, 0.16]], [0.018, 0.013, 0.006], { tubularSegments: 18, radialSegments: 10, capEnds: true }),
        aortaMat
      );
      grp.add(body, aorta, venaCava, coronary);
      for (var ab = 0; ab < 3; ab++) {
        var bx = -0.02 + ab * 0.075;
        grp.add(new THREE.Mesh(
          variableTube([[bx, 0.64, 0.0], [bx + 0.02, 0.82, -0.01]], [0.028, 0.024], { tubularSegments: 10, radialSegments: 10, capEnds: true }),
          aortaMat
        ));
      }
    } else if (kind === 'stomach') {
      var stomMat = o.cutaway
        ? glassLiquidMaterial(0xfb7185, { opacity: 0.52, roughness: 0.16 })
        : organTissueMaterial(0xe11d48, { roughness: 0.34, clearcoat: 0.62 });
      var jPts = [[-0.14, 0.66, 0], [-0.12, 0.40, 0.02], [0.22, 0.26, 0.04], [0.28, -0.10, 0.05], [0.06, -0.38, 0.03], [-0.26, -0.28, 0], [-0.36, -0.44, -0.02]];
      var stomMesh = new THREE.Mesh(
        variableTube(jPts, [0.072, 0.095, 0.24, 0.27, 0.20, 0.11, 0.078], { tubularSegments: 48, radialSegments: 26, capEnds: true }),
        stomMat
      );
      grp.add(stomMesh);
      if (o.cutaway !== false) {
        var acidPool = new THREE.Mesh(
          loftSlices([
            { x: -0.12, y: -0.26, z: 0.02, rx: 0.08, ry: 0.07 },
            { x: 0.08,  y: -0.28, z: 0.03, rx: 0.17, ry: 0.12 },
            { x: 0.20,  y: -0.14, z: 0.04, rx: 0.16, ry: 0.11 }
          ], { tubularSegments: 20, radialSegments: 20 }),
          glassLiquidMaterial(0xf59e0b, { opacity: 0.68, roughness: 0.08 })
        );
        grp.add(acidPool);
      }
    } else if (kind === 'liver') {
      var livMat = organTissueMaterial(o.fatty ? 0xd97706 : 0x7f1d1d, { roughness: 0.32, clearcoat: 0.66 });
      var rightLobe = new THREE.Mesh(
        loftSlices([
          { x: -0.44, y: 0.06, z: 0.02, rx: 0.18, ryTop: 0.26, ryBottom: 0.18 },
          { x: -0.12, y: 0.08, z: 0.04, rx: 0.26, ryTop: 0.34, ryBottom: 0.22 },
          { x: 0.14,  y: 0.14, z: 0.02, rx: 0.16, ryTop: 0.22, ryBottom: 0.12 }
        ], { tubularSegments: 28, radialSegments: 26 }),
        livMat
      );
      var leftLobe = new THREE.Mesh(
        loftSlices([
          { x: 0.08, y: 0.14, z: 0.03, rx: 0.14, ryTop: 0.20, ryBottom: 0.10 },
          { x: 0.42, y: 0.16, z: 0.00, rx: 0.06, ryTop: 0.10, ryBottom: 0.05 }
        ], { tubularSegments: 20, radialSegments: 22 }),
        livMat
      );
      var lig = new THREE.Mesh(
        variableTube([[0.09, 0.34, 0.14], [0.07, 0.10, 0.21], [0.06, -0.10, 0.15]], [0.016, 0.018, 0.012], { tubularSegments: 16, radialSegments: 10, capEnds: true }),
        organTissueMaterial(0xfef3c7, { roughness: 0.50 })
      );
      var gall = new THREE.Mesh(new THREE.SphereGeometry(0.085, 18, 14), organTissueMaterial(0x15803d, { roughness: 0.28, clearcoat: 0.75 }));
      gall.scale.set(0.85, 1.45, 0.85);
      gall.position.set(-0.14, -0.16, 0.11);
      gall.rotation.z = 0.35;
      grp.add(rightLobe, leftLobe, lig, gall);
    } else if (kind === 'kidney') {
      var kidMat = organTissueMaterial(0x991b1b, { roughness: 0.34, clearcoat: 0.60 });
      var beanPts = [[0.06, 0.44, 0], [0.24, 0.26, 0], [0.28, 0.0, 0], [0.24, -0.26, 0], [0.06, -0.44, 0]];
      var cortex = new THREE.Mesh(
        variableTube(beanPts, [0.16, 0.22, 0.21, 0.22, 0.16], { tubularSegments: 36, radialSegments: 24, capEnds: true }),
        kidMat
      );
      var ureter = new THREE.Mesh(
        variableTube([[0.02, 0.02, 0], [-0.14, -0.18, 0], [-0.18, -0.62, 0]], [0.065, 0.036, 0.028], { tubularSegments: 22, radialSegments: 14, capEnds: true }),
        organTissueMaterial(0xfbbf24, { roughness: 0.42 })
      );
      grp.add(cortex, ureter);
    } else if (kind === 'lungs') {
      var lungMat = organTissueMaterial(0xf472b6, { roughness: 0.42, clearcoat: 0.45 });
      var trachMat = organTissueMaterial(0xe0f2fe, { roughness: 0.34 });
      grp.add(new THREE.Mesh(
        variableTube([[0, 0.68, 0], [0, 0.26, 0]], [0.062, 0.058], { tubularSegments: 16, radialSegments: 16, capEnds: true }),
        trachMat
      ));
      for (var ls = -1; ls <= 1; ls += 2) {
        var lobe = new THREE.Mesh(
          loftSlices([
            { x: ls * 0.28, y: -0.40, z: 0, rx: 0.22, ry: 0.18, squareness: 0.20 },
            { x: ls * 0.30, y: 0.02,  z: 0, rx: 0.25, ry: 0.21, squareness: 0.16 },
            { x: ls * 0.20, y: 0.42,  z: 0, rx: 0.13, ry: 0.12, squareness: 0.10 }
          ], { up: [0, 0, 1], tubularSegments: 28, radialSegments: 24 }),
          lungMat
        );
        var bronchus = new THREE.Mesh(
          variableTube([[0, 0.28, 0], [ls * 0.20, 0.12, 0.02]], [0.048, 0.036], { tubularSegments: 12, radialSegments: 12, capEnds: true }),
          trachMat
        );
        grp.add(lobe, bronchus);
      }
    } else if (kind === 'tooth') {
      var enamelMat = new THREE.MeshPhysicalMaterial({ color: 0xf8fafc, roughness: 0.16, clearcoat: 0.92 });
      var gumMat = organTissueMaterial(0xf43f5e, { roughness: 0.40, clearcoat: 0.50 });
      var crown = new THREE.Mesh(
        loftSlices([
          { x: 0, y: 0.04, z: 0, rx: 0.24, ry: 0.22, squareness: 0.36 },
          { x: 0, y: 0.36, z: 0, rx: 0.29, ry: 0.26, squareness: 0.42 },
          { x: 0, y: 0.50, z: 0, rx: 0.25, ry: 0.23, squareness: 0.38 }
        ], { up: [0, 0, 1], tubularSegments: 22, radialSegments: 28 }),
        enamelMat
      );
      for (var rs = -1; rs <= 1; rs += 2) {
        grp.add(new THREE.Mesh(
          variableTube([[rs * 0.11, 0.06, 0], [rs * 0.15, -0.24, 0], [rs * 0.12, -0.52, 0]], [0.10, 0.065, 0.020], { tubularSegments: 18, radialSegments: 14, capEnds: true }),
          enamelMat
        ));
      }
      var gum = new THREE.Mesh(
        loftSlices([
          { x: -0.44, y: -0.14, z: 0, rx: 0.22, ry: 0.28, squareness: 0.35 },
          { x: 0.44,  y: -0.14, z: 0, rx: 0.22, ry: 0.28, squareness: 0.35 }
        ], { tubularSegments: 14, radialSegments: 22 }),
        gumMat
      );
      grp.add(crown, gum);
    } else if (kind === 'spine') {
      var boneVMat = new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.40 });
      var discMat = new THREE.MeshPhysicalMaterial({ color: 0x38bdf8, roughness: 0.22, clearcoat: 0.80 });
      var nerveMat = new THREE.MeshStandardMaterial({ color: 0xfacc15, emissive: 0xeab308, emissiveIntensity: 0.65, roughness: 0.25 });
      for (var vi = 0; vi < 4; vi++) {
        var vy = -0.45 + vi * 0.30;
        var vBody = new THREE.Mesh(new THREE.CylinderGeometry(0.18, 0.18, 0.17, 24), boneVMat);
        vBody.position.set(0, vy, 0.04);
        var spinous = new THREE.Mesh(
          variableTube([[0, vy, -0.10], [0, vy - 0.05, -0.32]], [0.055, 0.028], { tubularSegments: 10, radialSegments: 10, capEnds: true }),
          boneVMat
        );
        grp.add(vBody, spinous);
        if (vi < 3) {
          var isHernia = Boolean(o.herniated) && vi === 1;
          var disc = new THREE.Mesh(
            new THREE.CylinderGeometry(0.182, 0.182, 0.09, 24),
            isHernia ? organTissueMaterial(0xef4444, { roughness: 0.30 }) : discMat
          );
          disc.position.set(0, vy + 0.15, 0.04);
          grp.add(disc);
          if (isHernia) {
            var bulge = new THREE.Mesh(new THREE.SphereGeometry(0.085, 16, 14), organTissueMaterial(0xdc2626));
            bulge.position.set(0.14, vy + 0.15, -0.10);
            grp.add(bulge);
          }
          var nRoot = new THREE.Mesh(
            variableTube([[0.06, vy + 0.15, -0.10], [0.24, vy + 0.11, -0.08], [0.44, vy + 0.03, -0.04]], [0.024, 0.020, 0.014], { tubularSegments: 14, radialSegments: 10, capEnds: true }),
            nerveMat
          );
          grp.add(nRoot);
        }
      }
    } else if (kind === 'skin_follicle') {
      var epi = new THREE.Mesh(new THREE.BoxGeometry(0.92, 0.12, 0.68), organTissueMaterial(0xe8b496, { roughness: 0.48 }));
      epi.position.y = 0.28;
      var derm = new THREE.Mesh(new THREE.BoxGeometry(0.92, 0.34, 0.68), organTissueMaterial(0xfda4af, { roughness: 0.46 }));
      derm.position.y = 0.05;
      var fat = new THREE.Mesh(new THREE.BoxGeometry(0.92, 0.20, 0.68), organTissueMaterial(0xfbbf24, { roughness: 0.42 }));
      fat.position.y = -0.22;
      var hStrand = hairStrand([[0, -0.12, 0.35], [0.02, 0.26, 0.35], [0.12, 0.68, 0.38], [0.24, 0.96, 0.42]], 0.034, { tipRadius: 0.002 });
      grp.add(epi, derm, fat, hStrand);
    } else {
      // 'blood_vessel': 3/4 open cutaway artery w/ biconcave red blood cells
      var wallMat = organTissueMaterial(0x991b1b, { roughness: 0.38, side: THREE.DoubleSide });
      var outer = new THREE.Mesh(new THREE.CylinderGeometry(0.36, 0.36, 1.56, 32, 1, true, Math.PI * 0.38, Math.PI * 1.45), wallMat);
      outer.rotation.z = Math.PI * 0.5;
      grp.add(outer);
      var rbcMat = organTissueMaterial(0xdc2626, { roughness: 0.28, clearcoat: 0.72 });
      for (var ri = 0; ri < 14; ri++) {
        var rbc = new THREE.Mesh(new THREE.SphereGeometry(0.088, 18, 12), rbcMat);
        rbc.scale.set(1.0, 0.42, 1.0);
        rbc.position.set(-0.62 + (ri / 13) * 1.24, Math.sin(ri * 2.1) * 0.14, Math.cos(ri * 1.7) * 0.12);
        rbc.rotation.set(ri * 0.5, ri * 0.3, ri * 0.4);
        grp.add(rbc);
      }
    }
    return grp;
  }

  /**
   * Universal Home Cutaway Master-Builder ('utrap_pipe' | 'wall_leak' | 'ac_unit') for `masalah_rumah`.
   */
  function homeCutaway3D(type, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var kind = String(type || 'utrap_pipe').toLowerCase();
    var grp = new THREE.Group();

    if (kind === 'utrap_pipe') {
      var pvcMat = glassLiquidMaterial(0xe2e8f0, { opacity: 0.34, roughness: 0.10 });
      var nutMat = softPropMaterial(0xf8fafc, { roughness: 0.32 });
      var pipePts = [[-0.28, 0.68, 0], [-0.28, 0.02, 0], [-0.14, -0.26, 0], [0.14, -0.26, 0], [0.26, 0.06, 0], [0.26, 0.34, 0], [0.64, 0.34, 0]];
      var pipe = new THREE.Mesh(variableTube(pipePts, [0.105, 0.105, 0.105, 0.105, 0.105, 0.105, 0.105], { tubularSegments: 48, radialSegments: 22, capEnds: false }), pvcMat);
      var water = new THREE.Mesh(variableTube([[-0.28, 0.08, 0], [-0.14, -0.25, 0], [0.14, -0.25, 0], [0.26, 0.05, 0]], [0.084, 0.084, 0.084, 0.084], { tubularSegments: 28, radialSegments: 18, capEnds: true }), glassLiquidMaterial(0x38bdf8, { opacity: 0.66 }));
      grp.add(pipe, water);
      [[-0.28, 0.48], [-0.28, 0.12], [0.26, 0.18]].forEach(function (np) {
        var nut = new THREE.Mesh(new THREE.CylinderGeometry(0.135, 0.135, 0.075, 16), nutMat);
        nut.position.set(np[0], np[1], 0);
        grp.add(nut);
      });
      if (o.clogged !== false) {
        var clog = new THREE.Mesh(new THREE.SphereGeometry(0.088, 16, 14), organTissueMaterial(0x451a03, { roughness: 0.75 }));
        clog.scale.set(1.25, 0.88, 0.88);
        clog.position.set(0.0, -0.25, 0);
        grp.add(clog);
      }
    } else if (kind === 'ac_unit') {
      var bodyMat = softPropMaterial(0xf8fafc, { roughness: 0.25 });
      var casing = new THREE.Mesh(
        loftSlices([
          { x: -0.68, y: 0.12, z: 0, rx: 0.22, ry: 0.20, squareness: 0.48 },
          { x: 0.68,  y: 0.12, z: 0, rx: 0.22, ry: 0.20, squareness: 0.48 }
        ], { tubularSegments: 16, radialSegments: 26 }),
        bodyMat
      );
      var coil = new THREE.Mesh(new THREE.BoxGeometry(1.12, 0.18, 0.08), satinMetal(0x38bdf8, { roughness: 0.30 }));
      coil.position.set(0, 0.16, 0.16);
      grp.add(casing, coil);
    } else {
      var wall = new THREE.Mesh(new THREE.BoxGeometry(1.08, 0.92, 0.32), ceramicTileMaterial(0xcbd5e1, { groutColor: 0x64748b }));
      var stain = new THREE.Mesh(new THREE.CircleGeometry(0.28, 24), new THREE.MeshBasicMaterial({ color: 0x0284c7, transparent: true, opacity: 0.55 }));
      stain.position.set(0.06, 0.08, 0.165);
      grp.add(wall, stain);
    }
    return grp;
  }

  /**
   * Universal Product Packaging Master-Builder ('bottle' | 'cream_tube' | 'blister_pack') for 20% Closing Solution Scenes!
   */
  function productPackage3D(type, opts) {
    var THREE = window.THREE;
    var o = opts || {};
    var kind = String(type || 'bottle').toLowerCase();
    var labelHex = o.labelColor !== undefined ? o.labelColor : 0x065f46;
    var accentHex = o.accentColor !== undefined ? o.accentColor : 0xd4af37;
    var grp = new THREE.Group();

    if (kind === 'cream_tube') {
      // Smooth Cylindrical Nozzle -> Oval Body -> Flat Crimped Tail Seal!
      var tubeBody = new THREE.Mesh(
        loftSlices([
          { x: 0, y: 0.18, z: 0, rx: 0.13, ry: 0.13, squareness: 0.05 },
          { x: 0, y: 0.48, z: 0, rx: 0.19, ry: 0.15, squareness: 0.12 },
          { x: 0, y: 0.86, z: 0, rx: 0.23, ry: 0.09, squareness: 0.22 },
          { x: 0, y: 1.14, z: 0, rx: 0.26, ry: 0.018, squareness: 0.55 }
        ], { up: [0, 0, 1], tubularSegments: 36, radialSegments: 30 }),
        softPropMaterial(0xf8fafc, { roughness: 0.26 })
      );
      var crimpBar = new THREE.Mesh(new THREE.BoxGeometry(0.53, 0.055, 0.032), satinMetal(0xe2e8f0, { roughness: 0.35 }));
      crimpBar.position.y = 1.16;
      var tubeCap = new THREE.Mesh(new THREE.CylinderGeometry(0.125, 0.132, 0.18, 28), softPropMaterial(labelHex, { roughness: 0.30 }));
      tubeCap.position.y = 0.09;
      var band = new THREE.Mesh(
        loftSlices([
          { x: 0, y: 0.42, z: 0, rx: 0.194, ry: 0.154, squareness: 0.12 },
          { x: 0, y: 0.78, z: 0, rx: 0.224, ry: 0.105, squareness: 0.20 }
        ], { up: [0, 0, 1], tubularSegments: 18, radialSegments: 28 }),
        softPropMaterial(labelHex, { roughness: 0.34 })
      );
      grp.add(tubeBody, crimpBar, tubeCap, band);
    } else if (kind === 'blister_pack') {
      var sheet = new THREE.Mesh(new THREE.BoxGeometry(0.76, 1.04, 0.018), satinMetal(0xcbd5e1, { roughness: 0.28, metalness: 0.82 }));
      grp.add(sheet);
      var domeMat = glassLiquidMaterial(0xffffff, { opacity: 0.28, roughness: 0.05 });
      var capA = new THREE.MeshPhysicalMaterial({ color: labelHex, roughness: 0.20, clearcoat: 0.85 });
      var capB = new THREE.MeshPhysicalMaterial({ color: 0xf8fafc, roughness: 0.22, clearcoat: 0.80 });
      for (var row = -1; row <= 1; row++) {
        for (var col = -1; col <= 1; col += 2) {
          var cx = col * 0.18;
          var cy = row * 0.30;
          var pillA = new THREE.Mesh(new THREE.CapsuleGeometry(0.052, 0.065, 10, 16), capA);
          pillA.rotation.z = Math.PI * 0.5;
          pillA.position.set(cx - 0.03, cy, 0.04);
          var pillB = new THREE.Mesh(new THREE.CapsuleGeometry(0.050, 0.065, 10, 16), capB);
          pillB.rotation.z = Math.PI * 0.5;
          pillB.position.set(cx + 0.03, cy, 0.04);
          var dome = new THREE.Mesh(new THREE.SphereGeometry(0.11, 18, 12, 0, Math.PI * 2, 0, Math.PI * 0.5), domeMat);
          dome.rotation.x = Math.PI * 0.5;
          dome.scale.set(1.25, 1.0, 0.72);
          dome.position.set(cx, cy, 0.01);
          grp.add(pillA, pillB, dome);
        }
      }
    } else {
      // 'bottle'
      var bPts = [
        new THREE.Vector2(0, 0), new THREE.Vector2(0.32, 0), new THREE.Vector2(0.35, 0.06),
        new THREE.Vector2(0.35, 0.76), new THREE.Vector2(0.20, 0.98), new THREE.Vector2(0.20, 1.14),
        new THREE.Vector2(0.18, 1.14), new THREE.Vector2(0.18, 0.96), new THREE.Vector2(0.32, 0.74),
        new THREE.Vector2(0.32, 0.05), new THREE.Vector2(0, 0.05)
      ];
      var glass = new THREE.Mesh(new THREE.LatheGeometry(bPts, 40), glassLiquidMaterial(o.glassColor || 0x9a4b0a, { opacity: 0.74 }));
      var cap = new THREE.Mesh(new THREE.CylinderGeometry(0.225, 0.23, 0.20, 36), satinMetal(accentHex));
      cap.position.y = 1.18;
      var lbl = new THREE.Mesh(new THREE.CylinderGeometry(0.355, 0.355, 0.48, 40, 1, true, -2.0, 4.0), softPropMaterial(labelHex, { roughness: 0.36 }));
      lbl.position.y = 0.42;
      var crest = new THREE.Mesh(new THREE.TorusGeometry(0.09, 0.011, 12, 28), satinMetal(accentHex));
      crest.position.set(0, 0.46, 0.358);
      grp.add(glass, cap, lbl, crest);
    }
    return grp;
  }

  window.Kantor3D = {
    smoothstep: smoothstep,
    createStudioEnv: createStudioEnv,
    setupStudioLighting: setupStudioLighting,
    setupLightStudio: setupLightStudio,
    satinMetal: satinMetal,
    skinMaterial: skinMaterial,
    softPropMaterial: softPropMaterial,
    fabricKnitMaterial: fabricKnitMaterial,
    leatherMaterial: leatherMaterial,
    woodMaterial: woodMaterial,
    hairMaterial: hairMaterial,
    hairStrand: hairStrand,
    hairBundle: hairBundle,
    organTissueMaterial: organTissueMaterial,
    glassLiquidMaterial: glassLiquidMaterial,
    ceramicTileMaterial: ceramicTileMaterial,
    anatomicalCutCap: anatomicalCutCap,
    studioPedestal: studioPedestal,
    loftSlices: loftSlices,
    variableTube: variableTube,
    soccerBall: soccerBall,
    footballPitch: footballPitch,
    goalPost: goalPost,
    trajectoryArrow3D: trajectoryArrow3D,
    stylizedPlayer3D: stylizedPlayer3D,
    everydayPerson3D: everydayPerson3D,
    legAndFoot3D: legAndFoot3D,
    kneeJoint3D: kneeJoint3D,
    hand3D: hand3D,
    magnifierCutaway3D: magnifierCutaway3D,
    organModel3D: organModel3D,
    homeCutaway3D: homeCutaway3D,
    productPackage3D: productPackage3D,
    makeScaleLabel: makeScaleLabel,
    placeOnCutawayFront: placeOnCutawayFront,
    createAtmosphereParticles: createAtmosphereParticles
  };
})();
