<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
class JSC16_3D_Ajax_Handler {
    public static function init() {
        add_action( 'wp_ajax_jsc16_3d_guardar_design_temporario', array( __CLASS__, 'guardar_design_temporario' ) );
        add_action( 'wp_ajax_nopriv_jsc16_3d_guardar_design_temporario', array( __CLASS__, 'guardar_design_temporario' ) );
    }
    public static function guardar_design_temporario() {
        check_ajax_referer( 'jsc16_3d_design_nonce', 'security' );
        if ( empty( $_POST['produto_id'] ) ) {
            wp_send_json_error( array( 'message' => 'ID do produto em falta.' ) );
        }
        $produto_id = isset($_POST['produto_id']) ? intval($_POST['produto_id']) : 0;
        $design_id = uniqid('design_');
        $upload_dir = wp_upload_dir();
        $pasta_destinos = $upload_dir['basedir'] . '/pedidos-3d/';
        if ( isset( $_FILES['imagem_original']['error'], $_FILES['imagem_original']['name'], $_FILES['imagem_original']['tmp_name'] ) && UPLOAD_ERR_OK === (int) $_FILES['imagem_original']['error'] ) {
            $nome_bruto    = sanitize_file_name( wp_unslash( $_FILES['imagem_original']['name'] ) );
            $caminho_temp  = sanitize_text_field( $_FILES['imagem_original']['tmp_name'] );
            $tipos_permitidos = array( 'image/jpeg', 'image/png', 'image/webp' );
            $info_ficheiro    = wp_check_filetype_and_ext( $caminho_temp, $nome_bruto );
            if ( ! in_array( $info_ficheiro['type'], $tipos_permitidos, true ) || empty( $info_ficheiro['ext'] ) ) {
                wp_send_json_error( array( 'message' => __( 'Formato de ficheiro inválido. Envie apenas JPG, PNG ou WEBP.', 'jsc16-3d-custom-print' ) ) );
            }
            if ( ! function_exists( 'WP_Filesystem' ) ) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
            }
            WP_Filesystem();
            global $wp_filesystem;
            $nome_original_salvar = $design_id . '_original.' . sanitize_file_name( $info_ficheiro['ext'] );
            $destino_final        = $pasta_destinos . $nome_original_salvar;
            if ( ! $wp_filesystem || ! $wp_filesystem->move( $caminho_temp, $destino_final, true ) ) {
                wp_send_json_error( array( 'message' => __( 'Falha ao guardar a imagem no servidor.', 'jsc16-3d-custom-print' ) ) );
            }
        }
        if ( ! empty( $_POST['imagem_prova'] ) ) {
            $img_prova_raw = sanitize_text_field( wp_unslash( $_POST['imagem_prova'] ) );
            $img_prova_b64 = preg_replace( '#^data:image/\w+;base64,#i', '', $img_prova_raw );
            $dados_prova   = base64_decode( $img_prova_b64, true );
            if ( false !== $dados_prova && isset( $wp_filesystem ) ) {
                $wp_filesystem->put_contents( $pasta_destinos . $design_id . '_prova.png', $dados_prova, FS_CHMOD_FILE );
            }
        }
        if ( ! empty( $_POST['imagem_prova2'] ) ) {
            $img_prova2_raw = sanitize_text_field( wp_unslash( $_POST['imagem_prova2'] ) );
            $img_prova2_b64 = preg_replace( '#^data:image/\w+;base64,#i', '', $img_prova2_raw );
            $dados_prova2   = base64_decode( $img_prova2_b64, true );
            if ( false !== $dados_prova2 && isset( $wp_filesystem ) ) {
                $wp_filesystem->put_contents( $pasta_destinos . $design_id . '_prova2.png', $dados_prova2, FS_CHMOD_FILE );
            }
        }
        wp_send_json_success( array( 
            'design_id'   => $design_id,
            'design_x'    => isset($_POST['design_x']) ? floatval($_POST['design_x']) : 0,
            'design_y'    => isset($_POST['design_y']) ? floatval($_POST['design_y']) : 0,
            'largura_px'  => isset($_POST['largura_px']) ? floatval($_POST['largura_px']) : 0,
            'altura_px'   => isset($_POST['altura_px']) ? floatval($_POST['altura_px']) : 0,
            'zoom_factor' => isset($_POST['zoom_factor']) ? floatval($_POST['zoom_factor']) : 0
        ) );
    }
}
JSC16_3D_Ajax_Handler::init();
