document.addEventListener("DOMContentLoaded", function () {
    const open_modal = threeDWidgetData.open_modal
    if(open_modal == 1) {
        const modalBtn = document.querySelector("#modalBtn");
        const closeBtn = document.querySelector("#closeBtn");
        modalBtn.addEventListener("click",openModal);
        closeBtn.addEventListener("click",closeModal);
        window.onclick = function(event) {
            if (event.target == document.getElementById('myModal')) {
                closeModal();
            }
        }
    }else{
        load();
    }
    function openModal() {
        document.getElementById('myModal').style.display = 'block';
        load()
    }
    function closeModal() {
        document.getElementById('myModal').style.display = 'none';
    }
    function load(){
        const canvas = document.querySelector(".threeDWidgetCanvas");
        const slider = document.querySelector(".slider3D");
        const fullScreenButton = document.getElementById("FullScreen");
        const fullScreenIcon = document.getElementById("FullScreenIcon");
        if (!canvas) return;
    
        const scene = new THREE.Scene();
        
        let originalBackground = threeDWidgetData.background_null == 1 ? null : new THREE.Color(threeDWidgetData.background_color);
        scene.background = originalBackground;
    
        if(threeDWidgetData.fullScreen == 1){
            fullScreenIcon.style.display = "block";
        }else{
            fullScreenIcon.style.display = "none";
        }
            console.log(threeDWidgetData.slider_max);
        if(threeDWidgetData.slider_max > 0){
            console.log("block");
            slider.style.display = "block";
        }else{
            console.log("none");
            slider.style.display = "none";
        }
    
        const light = new THREE.AmbientLight(0xffffff, 2);
        scene.add(light);
        
        const light2 = new THREE.DirectionalLight(0xffffff, 2);
        light2.position.set(5, 5, 5);
        scene.add(light2);
        
        const light3 = new THREE.DirectionalLight(0xffffff, 2);
        scene.add(light3);
    
        slider.addEventListener("input", () => {
            const value = slider.value;
            const intensity = value == 0 ? (value + 1) * 2 : value * 2;
            light.intensity = intensity;
            light2.intensity = intensity;
            light3.intensity = intensity;
        });
        function loadModel() {
            const gltfLoader = new THREE.GLTFLoader();
            gltfLoader.load(
                threeDWidgetData.file_url,
                (gltf) => {
                    scene.add(gltf.scene);
                },
                undefined,
                (error) => {
                    console.error("خطا در بارگذاری فایل GLB:", error);
                }
            );
        }
        
        if (threeDWidgetData.lazyLoad == 1) {
            const observer = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        loadModel(); 
                        observer.disconnect(); 
                    }
                });
            }, { threshold: 0.1 });
    
            observer.observe(canvas);
        } else {
            loadModel(); 
        }
    
        const camera = new THREE.PerspectiveCamera(70, canvas.clientWidth / canvas.clientHeight, 0.1, 2000);
        const initialCameraPosition = { x: -0.958, y: 0.750, z: 1.586 }; 
        camera.position.set(initialCameraPosition.x, initialCameraPosition.y, initialCameraPosition.z);
        scene.add(camera);
    
        const initialWidth = canvas.clientWidth;
        const initialHeight = canvas.clientHeight;
    
        const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
        renderer.setSize(initialWidth, initialHeight);
    
        const controls = new THREE.OrbitControls(camera, renderer.domElement);
        if (threeDWidgetData.autoRotate != 1){
            controls.autoRotate = false;
        }else{
            controls.autoRotate = true;
        }
        if (threeDWidgetData.zoom != 1){
            controls.enableZoom = false;
        }else{
            controls.enableZoom = true;
        }
    
        function toggleFullScreen() {
            if (!document.fullscreenElement) {
                canvas.requestFullscreen().catch(err => {
                    console.error("خطا در ورود به حالت تمام صفحه:", err);
                });
                scene.background = new THREE.Color(0xffffff);
            } else {
                document.exitFullscreen();
            }
        }
        if(threeDWidgetData.fullScreen == 1){
            fullScreenButton.addEventListener("click", toggleFullScreen);
        }
        document.addEventListener("fullscreenchange", () => {
            if (document.fullscreenElement) {
                renderer.setSize(window.innerWidth, window.innerHeight);
                camera.aspect = window.innerWidth / window.innerHeight;
                scene.background = new THREE.Color(0xffffff);
            } else {
                renderer.setSize(initialWidth, initialHeight);
                camera.aspect = initialWidth / initialHeight;
                camera.position.set(initialCameraPosition.x, initialCameraPosition.y, initialCameraPosition.z);
                if (threeDWidgetData.autoRotate != 1){
                    controls.autoRotate = false;
                }else{
                    controls.autoRotate = true;
                }
                if (threeDWidgetData.zoom != 1){
                    controls.enableZoom = false;
                }else{
                    controls.enableZoom = true;
                }
                scene.background = originalBackground;
            }
            camera.updateProjectionMatrix();
        });
    
        function animate() {
            requestAnimationFrame(animate);
            controls.update();
            renderer.render(scene, camera);
        }
        animate();
    }
    
});
