import * as THREE from 'three';

const furVertex = `
    varying vec2 vUv;
    varying vec3 vNormal;
    varying vec3 vPosition;
    uniform float offset;
    void main() {
        vUv = uv;
        vNormal = normal;
        vPosition = position;
        vec3 displaced = position + normal * offset;
        gl_Position = projectionMatrix * modelViewMatrix * vec4(displaced, 1.0);
    }
`;

const furFragment = `
    varying vec2 vUv;
    varying vec3 vNormal;
    varying vec3 vPosition;
    uniform vec3 color;
    uniform vec3 tipColor;
    uniform float layer;
    
    float rand(vec2 co) {
        return fract(sin(dot(co.xy, vec2(12.9898, 78.233))) * 43758.5453);
    }
    
    void main() {
        float noise = rand(vUv * (30.0 + layer * 10.0));
        float alpha = smoothstep(0.15, 0.9, noise) * (1.0 - layer * 0.7);
        
        // Color gradient from base to tip
        vec3 finalColor = mix(color, tipColor, layer * 0.6);
        
        // Add subtle color variation
        float colorNoise = rand(vUv * 5.0) * 0.15;
        finalColor = finalColor * (0.85 + colorNoise);
        
        // Enhanced lighting
        vec3 lightDir = normalize(vec3(0.3, 0.8, 0.5));
        float diffuse = max(dot(normalize(vNormal), lightDir), 0.0);
        float ambient = 0.4;
        vec3 shaded = finalColor * (ambient + diffuse * 0.6);
        
        // Add rim lighting for depth
        float rim = 1.0 - max(dot(normalize(vNormal), vec3(0.0, 0.0, 1.0)), 0.0);
        shaded += rim * rim * 0.15 * tipColor;
        
        gl_FragColor = vec4(shaded, alpha);
        if (gl_FragColor.a < 0.15) discard;
    }
`;

export const createFurMaterial = (layer, layers, baseColor, tipColor, spacing = 0.005) => {
    return new THREE.ShaderMaterial({
        vertexShader: furVertex,
        fragmentShader: furFragment,
        transparent: true,
        depthWrite: false,
        uniforms: {
            offset: { value: layer * spacing },
            layer: { value: layer / layers },
            color: { value: new THREE.Color(baseColor) },
            tipColor: { value: new THREE.Color(tipColor) }
        }
    });
};

/**
 * Creates a fur group by cloning the mesh multiple times with different layers.
 * @param {THREE.Mesh} mesh - The base mesh to apply fur to.
 * @param {THREE.Color|number|string} baseColor - The base color of the fur.
 * @param {THREE.Color|number|string} tipColor - The tip color of the fur.
 * @param {number} layers - Number of fur layers (default: 28).
 * @param {number} spacing - Spacing between layers (default: 0.005).
 * @returns {THREE.Group} The group containing the original mesh and fur layers.
 */
export const furify = (mesh, baseColor, tipColor, layers = 28, spacing = 0.005) => {
    const g = new THREE.Group();
    // Add base mesh (solid skin layer)
    // This is crucial so we can see the model shape clearly
    const base = mesh.clone();
    base.material = new THREE.MeshStandardMaterial({
        color: baseColor,
        roughness: 0.6
    });
    g.add(base);

    for (let i = 0; i < layers; i++) {
        const m = mesh.clone();
        m.material = createFurMaterial(i, layers, baseColor, tipColor, spacing);
        g.add(m);
    }
    return g;
};
