import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { DRACOLoader } from 'three/addons/loaders/DRACOLoader.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

const moduleDataEl = document.getElementById('wp-script-module-data-jsc16-3d-viewer');
const jsc16_3d_dados = moduleDataEl ? JSON.parse(moduleDataEl.textContent) : null;

jQuery(document).ready(function($) {
    const ajaxUrl = jsc16_3d_dados.ajax_url;
    const produtoId = jsc16_3d_dados.produto_id;
    const pluginUrl = jsc16_3d_dados.plugin_url;
    const configModelo = jsc16_3d_dados.config;
    if (!configModelo) return;
    const $btnAddToCart = $('form.cart .single_add_to_cart_button');
    $btnAddToCart.prop('disabled', true).addClass('disabled');
    const $fileInput = $('#upload-imagem-cliente');
    const $nomeDoFicheiro = document.getElementById('nomeFicheiro');
    const $btnAprovar = $('#btn-aprovar-design');
    const container = document.getElementById('canvas-3d-personalizador-container');
    const canvas = document.getElementById('canvas-2d-editor');
    const ctxx = canvas.getContext('2d');
    ctxx.font = '16px Arial';
    ctxx.fillStyle = '#555';
    ctxx.textAlign = 'center';
    ctxx.textBaseline = 'middle';
    const x = canvas.width / 2;
    const y = canvas.height / 2;
    const lineHeight = 26;
    const padding = 20;
    const larguraMaxima = canvas.width - (padding * 2); 
    const linhas = [jsc16_3d_dados.txt.arraste, jsc16_3d_dados.txt.arraste2];
    ctxx.fillText(linhas[0], x, y - (lineHeight / 2), larguraMaxima);
    ctxx.fillText(linhas[1], x, y + (lineHeight / 2), larguraMaxima);
    let scene, camera, renderer, canvasTexture = canvas;
    let texturaThree = new THREE.CanvasTexture(canvasTexture);
    texturaThree.flipY = false;
    let model = null;
    let imgFundo = { img: null, x: 20, y: 20, zoom: 1 };
    let tocando = false;
    let EventosPonteiroAtivos = false;
    let ponteirosAtivos = [];
    let toqueInicialX = 0;
    let toqueInicialY = 0;
    let imagemInicialX = 0;
    let imagemInicialY = 0;
    let distanciaInicialDedos = 0;
    let zoomInicialImagem = 1;
    let rodando = configModelo.frontend.controlo_rotacao.auto_rodar;
    const anguloAlvo = configModelo.frontend.controlo_rotacao.angulo_paragem !== undefined ? configModelo.frontend.controlo_rotacao.angulo_paragem : 0;
    const xInicial = (configModelo.frontend.camera_posicao_inicial && configModelo.frontend.camera_posicao_inicial.x) ? configModelo.frontend.camera_posicao_inicial.x : 0;
    const yInicial = (configModelo.frontend.camera_posicao_inicial && configModelo.frontend.camera_posicao_inicial.y) ? configModelo.frontend.camera_posicao_inicial.y : 0;
    const zInicial = (configModelo.frontend.camera_posicao_inicial && configModelo.frontend.camera_posicao_inicial.z) ? configModelo.frontend.camera_posicao_inicial.z : 5;
    const minZoom = configModelo.frontend.controlo_rotacao.limitar_zoom.min || 2;
    const maxZoom = configModelo.frontend.controlo_rotacao.limitar_zoom.max || 7;
    let distanciaInicial3D = 0;
    let zInicial3D = 5;
    function init3D() {
        scene = new THREE.Scene();
        scene.background = new THREE.Color(0xe5e5e5);
        camera = new THREE.PerspectiveCamera(45, container.clientWidth / container.clientHeight, 0.1, 1000);
        camera.position.set(xInicial, yInicial, zInicial);
        const ambientLight = new THREE.AmbientLight(0xffffff, 1.2);
        scene.add(ambientLight);
        const dirLight = new THREE.DirectionalLight(0xffffff, 1.0);
        dirLight.position.set(5, 10, 5);
        scene.add(dirLight);
        renderer = new THREE.WebGLRenderer({ antialias: true, preserveDrawingBuffer: true });
        renderer.setSize(container.clientWidth, container.clientHeight);
        renderer.setPixelRatio(window.devicePixelRatio); 
        renderer.toneMapping = THREE.NeutralToneMapping;
        renderer.toneMappingExposure = 1.0;
        container.innerHTML = '';
        container.appendChild(renderer.domElement);
        const maxAnisotropy = renderer.capabilities.getMaxAnisotropy();
        texturaThree.anisotropy = maxAnisotropy;
        texturaThree.minFilter = THREE.LinearFilter;
        texturaThree.colorSpace = THREE.SRGBColorSpace;
        const pmremGenerator = new THREE.PMREMGenerator(renderer);
        scene.environment = pmremGenerator.fromScene(new RoomEnvironment(), 0.04).texture;
        pmremGenerator.dispose();
        scene.environmentIntensity = 0.8; 
        scene.environmentRotation.y = Math.PI / 2; 
        const dracoLoader = new DRACOLoader();
        dracoLoader.setDecoderPath(jsc16_3d_dados.draco_path);
        const gltfLoader = new GLTFLoader();
        gltfLoader.setDRACOLoader(dracoLoader);
        const caminhoModelo = pluginUrl + 'models/' + configModelo.frontend.ficheiro_3d;
        gltfLoader.load(caminhoModelo, function(gltf) {
            model = gltf.scene;
            scene.add(model); 
            model.position.set(0, -0.5, 0);
            animate();
        }, undefined, function(error) {
            console.error(jsc16_3d_dados.txt.erro_modelo, error);
        });
        window.addEventListener('resize', onWindowResize);
    }
    function animate() {
        requestAnimationFrame(animate);
        if (model) {
            if (rodando) {
                model.rotation.y += configModelo.frontend.controlo_rotacao.velocidade || 0.02;
            } else {
                model.rotation.y = anguloAlvo;
            }
        }
        renderer.render(scene, camera);
    }
    function onWindowResize() {
        if (!container) return;
        const largura = container.clientWidth;
        const altura = container.clientHeight;
        camera.aspect = largura / altura;
        camera.updateProjectionMatrix();
        renderer.setSize(largura, altura);
    }
    if (container) { init3D(); }
    $fileInput.on('change', function(e) {
        resetarAprovacao();
        const file = e.target.files[0];
        if (!file) return;
        const tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
        if (!tiposPermitidos.includes(file.type)) {
            alert(jsc16_3d_dados.txt.formato_invalido);
            $(this).val('');
            $('#nomeFicheiro').text('');
            return;
        }
        $nomeDoFicheiro.innerHTML = file.name;
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                const img = new Image();
                img.onload = function() {
                    const larguraMinima = parseInt(configModelo.frontend.upload_cliente.largura_minima_px) || 2000;
                    const alturaMinima = parseInt(configModelo.frontend.upload_cliente.altura_minima_px) || 930;
                    if (img.width < larguraMinima || img.height < alturaMinima) {
                        const mensagemAviso = jsc16_3d_dados.txt.aviso_resolucao + ' (' + img.width + 'x' + img.height + 'px).\n\n' +
                                            jsc16_3d_dados.txt.aviso_resolucao2 + '\n\n' +
                                            jsc16_3d_dados.txt.deseja_cancelar;
                        const aceitouRisco = confirm(mensagemAviso);
                        if (!aceitouRisco) {
                            $fileInput.val('');
                            return;
                        }
                    }
                    imgFundo.img = img;
                    imgFundo.x = 20;
                    imgFundo.y = 20;
                    imgFundo.zoom = 1;
                    executarRedesenho();
                    if (!EventosPonteiroAtivos){
                        configurarEventosPonteiro();
                    }
                };
                img.src = event.target.result;
            };
            reader.readAsDataURL(file);
        }
    });
    $btnAprovar.on('click', function(e) {
        e.preventDefault();
        const file = $fileInput[0].files[0];
        if (!file) {
            alert(jsc16_3d_dados.txt.escolha_imagem);
            return;
        }
        const estadoRotacaoOriginal = rodando;
        rodando = false;
        if (model) {
            model.rotation.y = anguloAlvo;
        }
        renderer.render(scene, camera);
        $btnAprovar.text(jsc16_3d_dados.txt.processando).prop('disabled', true);
        const imagemProvaBase64 = renderer.domElement.toDataURL('image/png');
        const imagemProva2Base64 = canvas.toDataURL('image/png');
        rodando = estadoRotacaoOriginal;
        const larguraRealAlvo = parseFloat(configModelo.frontend.upload_cliente.largura_minima_px) || 2000;
        const alturaRealAlvo = parseFloat(configModelo.frontend.upload_cliente.altura_minima_px) || 930;
        const pixelRatio = window.devicePixelRatio || 1;
        const larguraVisualCanvas = canvas.clientWidth * pixelRatio;
        const alturaVisualCanvas = canvas.clientHeight * pixelRatio;
        const escalaVisualBase = Math.min(larguraVisualCanvas / imgFundo.img.width, alturaVisualCanvas / imgFundo.img.height);
        const larguraVisualImagem = imgFundo.img.width * escalaVisualBase * imgFundo.zoom;
        const alturaVisualImagem = imgFundo.img.height * escalaVisualBase * imgFundo.zoom;
        const fatorProjecao = larguraRealAlvo / larguraVisualCanvas;
        const larguraFinalRealPx = larguraVisualImagem * fatorProjecao;
        const alturaFinalRealPx  = alturaVisualImagem * fatorProjecao;
        const xRealPx            = imgFundo.x * fatorProjecao;
        const yRealPx            = imgFundo.y * fatorProjecao;
        const zoomFactor         = Math.round((larguraFinalRealPx/imgFundo.img.width)*1000)/1000;
        let formData = new FormData();
        formData.append('action', 'jsc16_3d_guardar_design_temporario');
        formData.append('security', jsc16_3d_dados.nonce);
        formData.append('imagem_original', file);
        formData.append('imagem_prova', imagemProvaBase64);
        formData.append('imagem_prova2', imagemProva2Base64); 
        formData.append('produto_id', produtoId);
        formData.append('design_x', xRealPx);
        formData.append('design_y', yRealPx);
        formData.append('largura_px', larguraFinalRealPx);
        formData.append('altura_px', alturaFinalRealPx);
        formData.append('zoom_factor', zoomFactor);
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
				if (response.success) {
                    $btnAprovar.text(jsc16_3d_dados.txt.aprovado).css('background', '#4CAF50');
                    const $form = $('form.cart');
                    
                    if ($('#jsc16-3d-design-id-input').length === 0) {
                        $form.append('<input type="hidden" name="jsc16_3d_design_id" id="jsc16-3d-design-id-input" value="' + response.data.design_id + '">');
                    } else {
                        $('#jsc16-3d-design-id-input').val(response.data.design_id);
                    }

                    if ($('#jsc16-3d-coords-input-block').length === 0) {
                        $form.append(
                            '<div id="jsc16-3d-coords-input-block" style="display:none;">' +
                                '<input type="hidden" name="jsc16_3d_x" id="jsc16-3d-x" value="' + response.data.design_x + '">' +
                                '<input type="hidden" name="jsc16_3d_y" id="jsc16-3d-y" value="' + response.data.design_y + '">' +
                                '<input type="hidden" name="jsc16_3d_largura_px" id="jsc16-3d-largura_px" value="' + response.data.largura_px + '">' +
                                '<input type="hidden" name="jsc16_3d_altura_px" id="jsc16-3d-altura_px" value="' + response.data.altura_px + '">' +
                                '<input type="hidden" name="jsc16_3d_zoom_factor" id="jsc16-3d-zoom_factor" value="' + response.data.zoom_factor + '">' +
                            '</div>'
                        );
                    } else {
                        $('#jsc16-3d-x').val(response.data.design_x);
                        $('#jsc16-3d-y').val(response.data.design_y);
                        $('#jsc16-3d-largura_px').val(response.data.largura_px);
                        $('#jsc16-3d-altura_px').val(response.data.altura_px);
                        $('#jsc16-3d-zoom_factor').val(response.data.zoom_factor);
                    }

                    $btnAddToCart.prop('disabled', false).removeClass('disabled');
                } else {
                    alert(jsc16_3d_dados.txt.erro_processar + response.data.message);
                    $btnAprovar.text(jsc16_3d_dados.txt.aprovar).prop('disabled', false);
                }
            },
            error: function() {
                alert(jsc16_3d_dados.txt.erro_comunicacao);
                $btnAprovar.text(jsc16_3d_dados.txt.aprovar).prop('disabled', false);
            }
        });
    });
    $('#btn-pausar-rotacao').on('click', function(e) {
        e.preventDefault();
        rodando = !rodando;
        if (rodando) {
            $(this).text(jsc16_3d_dados.txt.pausar_rotacao);
        } else {
            $(this).text(jsc16_3d_dados.txt.retomar_rotacao);
        }
    });
    function executarRedesenho() {
        const ctx = canvas.getContext('2d');
        const pixelRatio = window.devicePixelRatio || 1;
        const aspectRatio = configModelo.frontend.upload_cliente.proporcao_obrigatoria || 1;
        const larguraVisual = canvas.clientWidth * pixelRatio;
        const alturaVisual = canvas.clientHeight * pixelRatio;
        canvas.width = larguraVisual;
        canvas.height = larguraVisual / aspectRatio;
        ctx.scale(pixelRatio, pixelRatio);
        if (!imgFundo.img) return;
        const escalaVisualBase = Math.min(larguraVisual / imgFundo.img.width, alturaVisual / imgFundo.img.height);
        const larguraFundo2D = imgFundo.img.width * escalaVisualBase * imgFundo.zoom;
        const alturaFundo2D = imgFundo.img.height * escalaVisualBase * imgFundo.zoom;
        ctx.fillStyle = "#ffffff";
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(imgFundo.img, imgFundo.x, imgFundo.y, larguraFundo2D, alturaFundo2D);
        if (texturaThree) {
            texturaThree.needsUpdate = true;
        }
        scene.traverse(function(child) {
            if (child.isMesh && child.material) {
                if (child.material.name === 'MatImg1') {
                    child.material.map = texturaThree;
                    child.material.needsUpdate = true;
                }
            }
        });
    }
    function resetarAprovacao() {
        if (!$btnAddToCart.prop('disabled')) {
            $btnAddToCart.prop('disabled', true);
        }
        if (!$btnAddToCart.hasClass('disabled')) {
            $btnAddToCart.addClass('disabled');
        }
        $btnAprovar.text(jsc16_3d_dados.txt.aprovar)
            .prop('disabled', false)
            .css('background', '');
    }
    function configurarEventosPonteiro() {
        EventosPonteiroAtivos = true;
        canvas.style.touchAction = 'none';
        canvas.addEventListener('pointerdown', function(e) {
            tocando = true;
            ponteirosAtivos.push(e);
            if (ponteirosAtivos.length === 1) {
                toqueInicialX = e.clientX;
                toqueInicialY = e.clientY;
                imagemInicialX = imgFundo.x;
                imagemInicialY = imgFundo.y;
                distanciaInicialDedos = 0;
            } else if (ponteirosAtivos.length === 2) {
                toqueInicialX = (ponteirosAtivos[0].clientX + ponteirosAtivos[1].clientX) / 2;
                toqueInicialY = (ponteirosAtivos[0].clientY + ponteirosAtivos[1].clientY) / 2;
                imagemInicialX = imgFundo.x;
                imagemInicialY = imgFundo.y;
                distanciaInicialDedos = Math.hypot(
                    ponteirosAtivos[0].clientX - ponteirosAtivos[1].clientX,
                    ponteirosAtivos[0].clientY - ponteirosAtivos[1].clientY
                    );
                zoomInicialImagem = imgFundo.zoom;
            }
        });
        canvas.addEventListener('pointermove', function(e) {
            if (!tocando || !imgFundo.img) return;
            resetarAprovacao();
            const index = ponteirosAtivos.findIndex(p => p.pointerId === e.pointerId);
            if (index !== -1) ponteirosAtivos[index] = e;
            if (ponteirosAtivos.length === 1 && distanciaInicialDedos === 0) {
                const deltaX = e.clientX - toqueInicialX;
                const deltaY = e.clientY - toqueInicialY;
                imgFundo.x = imagemInicialX + deltaX;
                imgFundo.y = imagemInicialY + deltaY;
            }else if (ponteirosAtivos.length === 2 && distanciaInicialDedos > 0) {
                const distanciaAtual = Math.hypot(
                    ponteirosAtivos[0].clientX - ponteirosAtivos[1].clientX,
                    ponteirosAtivos[0].clientY - ponteirosAtivos[1].clientY
                    );
                const fatorZoom = distanciaAtual / distanciaInicialDedos;
                imgFundo.zoom = Math.max(0.1, Math.min(zoomInicialImagem * fatorZoom, 5));
                const atualCentroX = (ponteirosAtivos[0].clientX + ponteirosAtivos[1].clientX) / 2;
                const atualCentroY = (ponteirosAtivos[0].clientY + ponteirosAtivos[1].clientY) / 2;
                imgFundo.x = imagemInicialX + (atualCentroX - toqueInicialX);
                imgFundo.y = imagemInicialY + (atualCentroY - toqueInicialY);
            }
            executarRedesenho();
        });
        const finalizarPonteiro = function(e) {
            ponteirosAtivos = ponteirosAtivos.filter(p => p.pointerId !== e.pointerId);
            if (ponteirosAtivos.length === 0) {
                tocando = false;
                distanciaInicialDedos = 0;
            } else if (ponteirosAtivos.length === 1) {
                toqueInicialX = ponteirosAtivos[0].clientX;
                toqueInicialY = ponteirosAtivos[0].clientY;
                imagemInicialX = imgFundo.x;
                imagemInicialY = imgFundo.y;
                distanciaInicialDedos = 0;
            }
        };
        canvas.addEventListener('pointerup', finalizarPonteiro);
        canvas.addEventListener('pointercancel', finalizarPonteiro);
        canvas.addEventListener('pointerleave', finalizarPonteiro);
        canvas.addEventListener('wheel', function(e) {
            if (!imgFundo.img) return;
            e.preventDefault();
            resetarAprovacao();
            const direcao = e.deltaY < 0 ? 1 : -1;
            const sensibilidade = 0.05;
            imgFundo.zoom = Math.max(0.1, Math.min(imgFundo.zoom + (direcao * sensibilidade), 5));
            executarRedesenho();
        }, { passive: false });
    }
    if (container) {
        container.addEventListener('wheel', function(e) {
            e.preventDefault();
            const direcao = e.deltaY < 0 ? -1 : 1;
            const sensibilidade = 0.2;
            camera.position.z = Math.max(minZoom, Math.min(camera.position.z + (direcao * sensibilidade), maxZoom));
        }, { passive: false });
        container.addEventListener('touchstart', function(e) {
            if (e.touches.length === 2) {
                distanciaInicial3D = Math.hypot(
                e.touches[0].clientX - e.touches[1].clientX,
                e.touches[0].clientY - e.touches[1].clientY
                );
                zInicial3D = camera.position.z;
            }
        });
        container.addEventListener('touchmove', function(e) {
            if (e.touches.length === 2 && distanciaInicial3D > 0) {
                e.preventDefault();
                const distanciaAtual = Math.hypot(
                e.touches[0].clientX - e.touches[1].clientX,
                e.touches[0].clientY - e.touches[1].clientY
                );
                const fatorZoom = distanciaInicial3D / distanciaAtual;
                camera.position.z = Math.max(minZoom, Math.min(zInicial3D * fatorZoom, maxZoom));
            }
        }, { passive: false });
        container.addEventListener('touchend', function(e) {
            if (e.touches.length < 2) distanciaInicial3D = 0;
        });
    }
});
