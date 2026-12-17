<?php
/**
 * Plugin Name: JSCoding16 3D Print Studio for WooCommerce
 * Description: Interactive 3D product image customizer for WooCommerce with automated print-ready TIFF/CMYK file generation.
 * Version:     0.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:      jscoding16
 * License:     GPLv2 or later
 * License URI: https://gnu.org
 * Text Domain: jsc16-3d-custom-print
 * Requires Plugins:  woocommerce
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'JSC16_3D_PATH', plugin_dir_path( __FILE__ ) );
define( 'JSC16_3D_URL', plugin_dir_url( __FILE__ ) );

register_activation_hook( __FILE__, 'jsc16_3d_ativar_plugin' );
function jsc16_3d_ativar_plugin() {
    $upload_dir    = wp_upload_dir();
    $pasta_3d      = trailingslashit( $upload_dir['basedir'] ) . 'pedidos-3d';
    $htaccess_file = trailingslashit( $pasta_3d ) . '.htaccess';
    if ( ! file_exists( $pasta_3d ) ) {
        wp_mkdir_p( $pasta_3d );
    }
    if ( file_exists( $pasta_3d ) && ! file_exists( $htaccess_file ) ) {
        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        WP_Filesystem();
        global $wp_filesystem;

        if ( $wp_filesystem ) {
            $wp_filesystem->put_contents( $htaccess_file, "Options -Indexes\n", FS_CHMOD_FILE );
        }
    }
}

add_action( 'plugins_loaded', 'jsc16_3d_inicializar_plugin', 10 );
function jsc16_3d_inicializar_plugin() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }
    require_once JSC16_3D_PATH . 'includes/class-jsc16-3d-ajax.php';
    require_once JSC16_3D_PATH . 'includes/class-jsc16-3d-cart.php';
    require_once JSC16_3D_PATH . 'includes/class-jsc16-3d-admin.php';
    require_once JSC16_3D_PATH . 'includes/class-jsc16-3d-converter.php';
}

add_action( 'wp_enqueue_scripts', 'jsc16_3d_carregar_assets' );
function jsc16_3d_carregar_assets() {
    if ( ! function_exists( 'is_product' ) || ! is_product() ) {
        return;
    }

    $produto_id = get_the_ID();
    $config_3d  = get_post_meta( $produto_id, '_jsc16_3d_modelo_config', true );
    if ( empty( $config_3d ) || ! is_array( $config_3d ) ) {
        return;
    }

    wp_enqueue_script( 'jquery' );

    // Regista os módulos Three.js r187 via API oficial do WordPress (gera o importmap automaticamente)
    wp_register_script_module(
        'three',
        JSC16_3D_URL . 'assets/js/three/three.module.js',
        array(),
        '0.187.0'
    );

    wp_register_script_module(
        'three/addons/loaders/GLTFLoader.js',
        JSC16_3D_URL . 'assets/js/three/jsm/loaders/GLTFLoader.js',
        array( 'three' ),
        '0.187.0'
    );

    wp_register_script_module(
        'three/addons/loaders/DRACOLoader.js',
        JSC16_3D_URL . 'assets/js/three/jsm/loaders/DRACOLoader.js',
        array( 'three' ),
        '0.187.0'
    );

    wp_register_script_module(
        'three/addons/environments/RoomEnvironment.js',
        JSC16_3D_URL . 'assets/js/three/jsm/environments/RoomEnvironment.js',
        array( 'three' ),
        '0.187.0'
    );

    wp_enqueue_script_module(
        'jsc16-3d-viewer',
        JSC16_3D_URL . 'assets/js/main-viewer.js',
        array(
            'three',
            'three/addons/loaders/GLTFLoader.js',
            'three/addons/loaders/DRACOLoader.js',
            'three/addons/environments/RoomEnvironment.js',
        ),
        '0.1.0'
    );

    wp_enqueue_style( 'jsc16-3d-styles', JSC16_3D_URL . 'assets/css/front-style.css', array(), '0.1.0' );
}

// Injeta os dados JSON de forma oficial para o Script Module (WordPress 6.5+)
add_filter( 'script_module_data_jsc16-3d-viewer', 'jsc16_3d_dados_modulo' );
function jsc16_3d_dados_modulo( array $data ) {
    if ( ! function_exists( 'is_product' ) || ! is_product() ) {
        return $data;
    }

    $produto_id = get_the_ID();
    $config_3d  = get_post_meta( $produto_id, '_jsc16_3d_modelo_config', true );
    if ( empty( $config_3d ) || ! is_array( $config_3d ) ) {
        return $data;
    }

    return array(
        'ajax_url'   => admin_url( 'admin-ajax.php' ),
        'nonce'      => wp_create_nonce( 'jsc16_3d_design_nonce' ),
        'produto_id' => $produto_id,
        'plugin_url' => JSC16_3D_URL,
        'draco_path' => JSC16_3D_URL . 'assets/js/three/draco/',
        'config'     => $config_3d,
        'txt'        => array(
            'aviso_resolucao' => __( 'A imagem escolhida tem uma resolução baixa', 'jsc16-3d-custom-print' ),
            'aviso_resolucao2'=> __( 'Se continuar, o produto final poderá ficar pixelizado ou desfocado.', 'jsc16-3d-custom-print' ),
            'deseja_cancelar' => __( 'Deseja cancelar ou continuar com esta imagem?', 'jsc16-3d-custom-print' ),
            'escolha_imagem'  => __( 'Por favor, escolha uma imagem antes de aprovar o design.', 'jsc16-3d-custom-print' ),
            'processando'     => __( 'A processar e converter...', 'jsc16-3d-custom-print' ),
            'aprovado'        => __( 'Design Aprovado!', 'jsc16-3d-custom-print' ),
            'aprovar'         => __( 'Aprovar Design', 'jsc16-3d-custom-print' ),
            'erro_comunicacao'=> __( 'Erro de comunicacao com o servidor.', 'jsc16-3d-custom-print' ),
            'erro_processar'  => __( 'Erro ao processar o design: ', 'jsc16-3d-custom-print' ),
            'erro_modelo'     => __( 'Erro ao carregar o modelo GLB/Draco: ', 'jsc16-3d-custom-print' ),
            'pausar_rotacao'  => __( 'Pausar Rotação', 'jsc16-3d-custom-print' ),
            'retomar_rotacao' => __( 'Retomar Rotação', 'jsc16-3d-custom-print' ),
            'arraste'         => __( 'Arraste a imagem aqui dentro', 'jsc16-3d-custom-print' ),
            'arraste2'        => __( 'e ajuste com o zoom.', 'jsc16-3d-custom-print' ),
            'formato_invalido'=> __( 'Formato inválido. Por favor, selecione apenas imagens JPG, PNG ou WEBP.', 'jsc16-3d-custom-print' ),
        ),
    );
}

add_action( 'woocommerce_before_add_to_cart_form', 'jsc16_3d_renderizar_canvas_contentor' );
function jsc16_3d_renderizar_canvas_contentor() {
    $produto_id = get_the_ID();
    $config_3d = get_post_meta( $produto_id, '_jsc16_3d_modelo_config', true );
    if ( empty( $config_3d ) || ! is_array( $config_3d ) ) {
        return;
    }
    $arVal = $config_3d['frontend']['upload_cliente']['proporcao_obrigatoria'] * 1000;
    $aspRat = ((int)$arVal) . '/1000';
    $largura_min = isset( $config_3d['frontend']['upload_cliente']['largura_minima_px'] ) ? intval( $config_3d['frontend']['upload_cliente']['largura_minima_px'] ) : 2000;
    $altura_min  = isset( $config_3d['frontend']['upload_cliente']['altura_minima_px'] ) ? intval( $config_3d['frontend']['upload_cliente']['altura_minima_px'] ) : 930;
    echo '<div id="jsc16-3d-personalizador-wrapper" style="margin-bottom: 20px; padding: 10px; background: #f9f9f9; border: 1px solid #ddd;">';
    echo '  <h3>' . esc_html__( 'Personalizador 3D', 'jsc16-3d-custom-print' ) . '</h3>';
    echo '  <div id="canvas-3d-personalizador-container" style="width: 100%; height: 300px; background: #000;"></div>';
    echo '  <button type="button" id="btn-pausar-rotacao" class="jsc16-3d-btn-personalizar" style="margin-top:10px; display:block; margin-left:auto;">' . esc_html__( 'Pausar Rotação', 'jsc16-3d-custom-print' ) . '</button>';
    echo '  <canvas id="canvas-2d-editor" style="width:80%; aspect-ratio:' . esc_attr( $aspRat ) . '; display:block; background: #fff; margin:auto; border: 4px solid #ddd; margin-top:15px; margin-bottom:15px;"></canvas>';
    echo '  <input type="file" id="upload-imagem-cliente" accept="image/jpeg, image/png, image/webp" hidden>
            <small>
            <label for="upload-imagem-cliente" class="jsc16-3d-btn-personalizar">' . esc_html__( 'Escolher o ficheiro', 'jsc16-3d-custom-print' ) . '</label>
            <span id="nomeFicheiro" style="font-size:14px;">' . esc_html__( 'Nenhum ficheiro selecionado', 'jsc16-3d-custom-print' ) . '</span>
            </small>';
    echo '  <span id="jsc16-3d-aviso-resolucao" style="display: block; margin-top: 5px; color: #413f3f; font-weight: 600; font-size: 12px;">';
    echo '    ' . esc_html__( 'Para garantir a máxima qualidade de impressão e evitar pixelização, envie uma imagem com tamanho mínimo de ', 'jsc16-3d-custom-print' ) . esc_html( $largura_min ) . 'px × ' . esc_html( $altura_min ) . 'px.';
    echo '  </span>';
    echo '  <span style="display: block; margin-top: 4px; color: #666; font-size: 12px;">';
    echo '    ' . esc_html__( 'Nota: As cores finais impressas podem apresentar ligeiras variações em relação à visualização no ecrã.', 'jsc16-3d-custom-print' );
    echo '  </span>';
    echo '  <button type="button" id="btn-aprovar-design" class="jsc16-3d-btn-personalizar" style="margin-top:10px;">' . esc_html__( 'Aprovar Design', 'jsc16-3d-custom-print' ) . '</button>';
    echo '</div>';
}
add_action( 'woocommerce_before_add_to_cart_button', 'jsc16_3d_injetar_nonce_carrinho' );
function jsc16_3d_injetar_nonce_carrinho() {
    $produto_id = get_the_ID();
    $config_3d  = get_post_meta( $produto_id, '_jsc16_3d_modelo_config', true );
    if ( empty( $config_3d ) || ! is_array( $config_3d ) ) {
        return;
    }
    wp_nonce_field( 'jsc16_3d_add_to_cart_action', 'jsc16_3d_cart_nonce' );
}
add_filter( 'woocommerce_loop_add_to_cart_link', 'jsc16_3d_alterar_botao_loop_loja', 10, 2 );
function jsc16_3d_alterar_botao_loop_loja( $html, $product ) {
    $config_3d = $product->get_meta( '_jsc16_3d_modelo_config' );
    if ( ! empty( $config_3d ) && is_array( $config_3d ) ) {
        $estilo_inline = 'background-color: #4f46e5 !important; color: #ffffff !important; font-weight: 600 !important; padding: 10px 20px !important; border-radius: 25px !important; display: inline-block !important; margin-top: 10px !important; text-decoration: none !important; border: none !important; box-shadow: 0 2px 4px rgba(79, 70, 229, 0.2) !important;';
        return sprintf(
            '<a href="%s" style="%s" class="button product_type_simple wc-forward">%s</a>',
            esc_url( $product->get_permalink() ),
            esc_attr( $estilo_inline ),
            esc_html__( 'Personalizar', 'jsc16-3d-custom-print' )
        );
    }
    return $html;
}
add_filter( 'woocommerce_blocks_product_grid_item_html', 'jsc16_3d_alterar_botao_blocos_loja', 10, 3 );
function jsc16_3d_alterar_botao_blocos_loja( $html, $data, $product ) {
    $config_3d = $product->get_meta( '_jsc16_3d_modelo_config' );
    if ( ! empty( $config_3d ) && is_array( $config_3d ) ) {
        $estilo_inline = 'background-color: #4f46e5 !important; color: #ffffff !important; font-weight: 600 !important; padding: 10px 20px !important; border-radius: 25px !important; display: inline-block !important; margin-top: 10px !important; text-decoration: none !important; border: none !important; box-shadow: 0 2px 4px rgba(79, 70, 229, 0.2) !important;';
        $novo_botao = sprintf(
            '<div class="wp-block-button wc-block-grid__product-add-to-cart"><a href="%s" style="%s" class="wp-block-button__link add_to_cart_button">%s</a></div>',
            esc_url( $product->get_permalink() ),
            esc_attr( $estilo_inline ),
            esc_html__( 'Personalizar', 'jsc16-3d-custom-print' )
        );
        $html = preg_replace( '/<div class="wp-block-button wc-block-grid__product-add-to-cart">.*?<\/div>/s', $novo_botao, $html );
    }
    return $html;
}
