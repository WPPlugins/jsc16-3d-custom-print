<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
class JSC16_3D_Admin_Production {
    public static function init() {
        add_action( 'admin_notices', array( __CLASS__, 'verificar_dependencia_imagick' ) );
        add_action( 'admin_menu', array( __CLASS__, 'adicionar_menu_producao' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'carregar_assets_admin' ) );
        add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'adicionar_aba_produto_3d' ) );
        add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'renderizar_painel_produto_3d' ) );
        add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'salvar_configuracao_produto_3d' ) );
    }
    public static function verificar_dependencia_imagick() {
        if ( ! class_exists( 'Imagick' ) ) {
            echo '<div class="notice notice-error">';
            echo '  <p><strong>' . esc_html__( 'Personalizador 3D:', 'jsc16-3d-custom-print' ) . '</strong> ' . esc_html__( 'A extensão PHP Imagick não está ativa neste servidor. Ative-a no seu painel de alojamento para gerar ficheiros TIFF/CMYK.', 'jsc16-3d-custom-print' ) . '</p>';
            echo '</div>';
        }
    }
    public static function adicionar_menu_producao() {
        add_menu_page(
            __( 'Painel de Produção 3D', 'jsc16-3d-custom-print' ),
            __( 'Produção 3D', 'jsc16-3d-custom-print' ),
            'manage_options',
            'jsc16-3d-producao',
            array( __CLASS__, 'renderizar_ecran_producao' ),
            JSC16_3D_URL . 'assets/icon-3d.svg',
            56
        );
    }
    public static function renderizar_ecran_producao() {
        if ( isset( $_GET['forcar_cmyk'] ) && check_admin_referer( 'jsc16_3d_forcar_cmyk' ) ) {
            $order_id_forcar = intval( $_GET['forcar_cmyk'] );
            $resultado = JSC16_3D_Converter_Handler::processar_cmyk_apos_pagamento( $order_id_forcar );
            if ( $resultado === 'sucesso' ) {
                echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'Sucesso: Ficheiro CMYK gravado e pronto para download!', 'jsc16-3d-custom-print' ) . '</strong></p></div>';
            } else {
                echo '<div class="notice notice-error is-dismissible"><p><strong>' . esc_html( $resultado ) . '</strong></p></div>';
            }
        }
        $upload_dir = wp_upload_dir();
        $base_url_imagens = $upload_dir['baseurl'] . '/pedidos-3d/';
        $pasta_local = $upload_dir['basedir'] . '/pedidos-3d/';
        $encomendas = wc_get_orders( array(
            'status' => array( 'processing', 'completed' ),
            'limit'  => 20,
        ) );
        if ( isset( $_GET['limpar_orfaos'] ) && check_admin_referer( 'jsc16_3d_limpar_orfaos' ) ) {
            $total_apagados = jsc16_3d_executar_limpeza_orfaos();
            /* translators: %d: Number of deleted temporary files */
            echo '<div class="notice notice-success is-dismissible"><p><strong>' . sprintf( esc_html__( 'Limpeza concluída: %d ficheiros temporários removidos.', 'jsc16-3d-custom-print' ), intval( $total_apagados ) ) . '</strong></p></div>';
        }
        $stats      = jsc16_3d_obter_estatisticas_ficheiros();
        $url_limpar = wp_nonce_url( admin_url( 'admin.php?page=jsc16-3d-producao&limpar_orfaos=1' ), 'jsc16_3d_limpar_orfaos' );
        echo '<div class="wrap">';
        echo '  <h1>' . esc_html__( 'Fila de Produção - Personalizador 3D', 'jsc16-3d-custom-print' ) . '</h1>';
        echo '  <div style="margin: 12px 0 15px; padding: 12px 15px; background: #fff; border: 1px solid #ccd0d4; border-left: 4px solid #2271b1;">';
        echo '    <p style="margin: 0 0 10px; font-size: 13px; color: #3c434a;">';
        echo '      <strong>' . esc_html__( 'Armazenamento:', 'jsc16-3d-custom-print' ) . '</strong> ';
        /* translators: %d: Number of files linked to active orders */
        echo        sprintf( esc_html__( '%d ficheiros associados a encomendas', 'jsc16-3d-custom-print' ), intval( $stats['associados'] ) ) . ' &nbsp;|&nbsp; ';
        /* translators: %d: Number of temporary unlinked files */
        echo        sprintf( esc_html__( '%d ficheiros temporários', 'jsc16-3d-custom-print' ), intval( $stats['temporarios'] ) ) . ' &nbsp;|&nbsp; ';
        /* translators: %d: Number of temporary files older than 24 hours */
        echo        '<strong>' . sprintf( esc_html__( '%d temporários (+24h)', 'jsc16-3d-custom-print' ), intval( $stats['expirados_24h'] ) ) . '</strong>';
        echo '    </p>';
        echo '    <a href="' . esc_url( $url_limpar ) . '" class="button button-secondary">' . esc_html__( 'Limpar Ficheiros Temporários (+24h)', 'jsc16-3d-custom-print' ) . '</a>';
        echo '  </div>';
        if ( get_option( 'jsc16_3d_usou_fallback_php' ) === '1' ) {
            echo '  <div class="notice notice-warning" style="margin: 15px 0;">';
            echo '    <p><strong>' . esc_html__( 'Aviso de Compatibilidade:', 'jsc16-3d-custom-print' ) . '</strong> ' . esc_html__( 'O servidor não suporta a gravação direta de TIFF via Imagick. Os ficheiros CMYK estão a ser gerados em modo de compatibilidade.', 'jsc16-3d-custom-print' ) . '</p>';
            echo '  </div>';
        }
        if ( get_option( 'jsc16_3d_usou_fallback_icc' ) === '1' ) {
            echo '  <div class="notice notice-warning" style="margin: 15px 0;">';
            echo '    <p><strong>' . esc_html__( 'Aviso de Gestão de Cor (ICC):', 'jsc16-3d-custom-print' ) . '</strong> ' . esc_html__( 'O servidor não suporta perfis de cor ICC no Imagick. A conversão CMYK está a ser feita por cálculo matemático padrão sem perfil embutido.', 'jsc16-3d-custom-print' ) . '</p>';
            echo '  </div>';
        }
        $perfil_srgb = JSC16_3D_PATH . 'profiles/srgb.icc';
        $perfil_cmyk = JSC16_3D_PATH . 'profiles/default_cmyk.icc';
        if ( ! file_exists( $perfil_srgb ) || ! file_exists( $perfil_cmyk ) ) {
            echo '  <div class="notice notice-warning" style="margin: 15px 0;">';
            echo '    <p><strong>' . esc_html__( 'Perfis de Cor em Falta:', 'jsc16-3d-custom-print' ) . '</strong> ' . esc_html__( 'Os ficheiros srgb.icc e cmyk.icc não foram encontrados na pasta /profiles/ do plugin. A conversão CMYK está a ser feita sem perfis de cor embutidos.', 'jsc16-3d-custom-print' ) . '</p>';
            echo '  </div>';
        }
        echo '  <table class="wp-list-table widefat fixed striped" style="margin-top: 20px;">';
        echo '    <thead>';
        echo '      <tr>';
        echo '        <th style="width: 80px;">' . esc_html__( 'Encomenda', 'jsc16-3d-custom-print' ) . '</th>';
        echo '        <th>' . esc_html__( 'Cliente / Data', 'jsc16-3d-custom-print' ) . '</th>';
        echo '        <th>' . esc_html__( 'Produto', 'jsc16-3d-custom-print' ) . '</th>';
        echo '        <th>' . esc_html__( 'Mockup 3D', 'jsc16-3d-custom-print' ) . '</th>';
        echo '        <th>' . esc_html__( 'Planta 2D', 'jsc16-3d-custom-print' ) . '</th>';
        echo '        <th>' . esc_html__( 'Dimensões / Coordenadas', 'jsc16-3d-custom-print' ) . '</th>';
        echo '        <th>' . esc_html__( 'Ficheiros para Impressão', 'jsc16-3d-custom-print' ) . '</th>';
        echo '      </tr>';
        echo '    </thead>';
        echo '    <tbody>';
        if ( empty( $encomendas ) ) {
            echo '<tr><td colspan="7">' . esc_html__( 'Nenhuma encomenda personalizada pendente.', 'jsc16-3d-custom-print' ) . '</td></tr>';
        } else {
            foreach ( $encomendas as $encomenda ) {
                foreach ( $encomenda->get_items() as $item_id => $item ) {
                    $design_id = $item->get_meta( '_jsc16_3d_design_id' );
                    if ( ! $design_id ) continue;
                    $provas_encontradas = glob( $pasta_local . $design_id . '_prova.png' );
                    $ficheiro_prova = ( ! empty( $provas_encontradas ) && is_array( $provas_encontradas ) ) ? reset( $provas_encontradas ) : '';
                    $url_prova = ! empty( $ficheiro_prova ) ? $base_url_imagens . basename( $ficheiro_prova ) : '';
                    $provas2_encontradas = glob( $pasta_local . $design_id . '_prova2.png' );
                    $ficheiro_prova2 = ( ! empty( $provas2_encontradas ) && is_array( $provas2_encontradas ) ) ? reset( $provas2_encontradas ) : '';
                    $url_prova2 = ! empty( $ficheiro_prova2 ) ? $base_url_imagens . basename( $ficheiro_prova2 ) : '';
                    $originais_encontrados = glob( $pasta_local . $design_id . '_original.*' );
                    $ficheiro_original = ( ! empty( $originais_encontrados ) && is_array( $originais_encontrados ) ) ? reset( $originais_encontrados ) : '';
                    $url_original = ! empty( $ficheiro_original ) ? $base_url_imagens . basename( $ficheiro_original ) : '#';
                    $x = $item->get_meta( '_jsc16_3d_x' );
                    $y = $item->get_meta( '_jsc16_3d_y' );
                    $largura = $item->get_meta( '_jsc16_3d_largura_px' );
                    $altura  = $item->get_meta( '_jsc16_3d_altura_px' );
                    $zoom  = $item->get_meta( '_jsc16_3d_zoom_factor' );
                    echo '<tr>';
                    echo '  <td><strong>#' . esc_html( $encomenda->get_id() ) . '</strong></td>';

                    echo '  <td>' . esc_html( $encomenda->get_billing_first_name() ) . ' ' . esc_html( $encomenda->get_billing_last_name() ) . '</td>';
                    echo '  <td>' . esc_html( $item->get_name() ) . '</td>';
                    echo '  <td>';
                    if ( ! empty( $url_prova ) ) {
                        echo '    <a href="' . esc_url( $url_prova ) . '" target="_blank"><img src="' . esc_url( $url_prova ) . '" style="max-width: 70px; height: auto; border: 1px solid #ccc;" /></a>';
                    }
                    echo '  </td>';
                    echo '  <td>';
                    if ( ! empty( $url_prova2 ) ) {
                        echo '    <a href="' . esc_url( $url_prova2 ) . '" target="_blank"><img src="' . esc_url( $url_prova2 ) . '" style="max-width: 70px; height: auto; border: 1px solid #ccc;" /></a>';
                    }
                    echo '  </td>';
                    echo '  <td style="font-size: 12px; line-height: 1.5; color: #444;">';
                    if ( $largura !== '' && $altura !== '' ) {
                        echo '    Zoom: ' . esc_html( $zoom ) . 'x<br>';
                        echo '    ' . esc_html__( 'Tamanho:', 'jsc16-3d-custom-print' ) . ' ' . esc_html( round( floatval( $largura ) ) ) . '×' . esc_html( round( floatval( $altura ) ) ) . 'px<br>';
                        echo '    ' . esc_html__( 'Posição X:', 'jsc16-3d-custom-print' ) . ' ' . esc_html( round( floatval( $x ) ) ) . 'px<br>';
                        echo '    ' . esc_html__( 'Posição Y:', 'jsc16-3d-custom-print' ) . ' ' . esc_html( round( floatval( $y ) ) ) . 'px';
                    } else {
                        echo '    <span style="color:#999;">' . esc_html__( 'Sem dados', 'jsc16-3d-custom-print' ) . '</span>';
                    }
                    echo '  </td>';
                    echo '  <td>';
                    echo '    <a href="' . esc_url( $url_original ) . '" class="button" target="_blank" style="min-width: 100px; text-align: center; margin-right: 5px; display: inline-block;">' . esc_html__( 'Original', 'jsc16-3d-custom-print' ) . '</a>';
                    $ficheiro_cmyk = $item->get_meta( '_jsc16_3d_ficheiro_cmyk' );
                    if ( $ficheiro_cmyk && file_exists( $pasta_local . $ficheiro_cmyk ) ) {
                        echo '    <a href="' . esc_url( $base_url_imagens . $ficheiro_cmyk ) . '" class="button button-primary" target="_blank" style="min-width: 100px; text-align: center; display: inline-block;">' . esc_html__( 'TIFF/CMYK', 'jsc16-3d-custom-print' ) . '</a>';
                    } else {
                        $url_forcar = wp_nonce_url( admin_url( 'admin.php?page=jsc16-3d-producao&forcar_cmyk=' . $encomenda->get_id() ), 'jsc16_3d_forcar_cmyk' );
                        echo '    <a href="' . esc_url( $url_forcar ) . '" class="button" style="min-width: 100px; text-align: center; display: inline-block; background: #ffb900; border-color: #e0a300; color: #000;">' . esc_html__( 'Gerar CMYK', 'jsc16-3d-custom-print' ) . '</a>';
                    }
                    echo '  </td>';
                    echo '</tr>';
                }
            }
        }
        echo '    </tbody></table></div>';
    }
    public static function adicionar_aba_produto_3d( $tabs ) {
        $tabs['jsc16_3d_modelo'] = array(
            'label'    => __( 'Modelo 3D', 'jsc16-3d-custom-print' ),
            'target'   => 'jsc16_3d_modelo_data_panel',
            'class'    => array( 'show_if_simple' ),
            'priority' => 60,
        );
        return $tabs;
    }
    public static function carregar_assets_admin( $hook ) {
        if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
            return;
        }
        $screen = get_current_screen();
        if ( ! $screen || 'product' !== $screen->post_type ) {
            return;
        }
        $css_admin = '
            .jsc16-3d-radio-group { display: flex; gap: 10px; flex-wrap: wrap; margin: 15px 0; clear: both; }
            #jsc16_3d_modelo_data_panel .jsc16-3d-radio-btn { 
                float: none !important; 
                width: auto !important; 
                margin: 0 !important; 
                display: inline-block !important; 
                padding: 8px 16px !important; 
                border: 1px solid #8c8f94; 
                border-radius: 4px; 
                background: #f6f7f7; 
                cursor: pointer; 
                font-weight: 600; 
                color: #2c3338; 
                transition: all 0.2s; 
            }
            #jsc16_3d_modelo_data_panel .jsc16-3d-radio-btn input { display: none !important; }
            #jsc16_3d_modelo_data_panel .jsc16-3d-radio-btn.ativo { background: #2271b1 !important; color: #fff !important; border-color: #2271b1 !important; }
        ';
        wp_register_style( 'jsc16-3d-admin-style', false, array(), '0.1.0' );
        wp_enqueue_style( 'jsc16-3d-admin-style' );
        wp_add_inline_style( 'jsc16-3d-admin-style', $css_admin );
        $js_admin = '
            jQuery(document).ready(function($) {
                $(".jsc16-3d-radio-btn input").on("change", function() {
                    $(".jsc16-3d-radio-btn").removeClass("ativo");
                    $(this).closest(".jsc16-3d-radio-btn").addClass("ativo");
                });
            });
        ';
        wp_register_script( 'jsc16-3d-admin-script', false, array( 'jquery' ), '0.1.0', true );
        wp_enqueue_script( 'jsc16-3d-admin-script' );
        wp_add_inline_script( 'jsc16-3d-admin-script', $js_admin );
    }
    public static function renderizar_painel_produto_3d() {
        global $post;
        $modelo_ativo = get_post_meta( $post->ID, '_jsc16_3d_modelo_selecionado', true );
        echo '<div id="jsc16_3d_modelo_data_panel" class="panel woocommerce_options_panel hidden">';
        wp_nonce_field( 'jsc16_3d_salvar_produto', 'jsc16_3d_produto_nonce' );
        echo '  <div class="options_group" style="padding: 15px 20px;">';
        echo '    <h3 style="margin-top: 0;">' . esc_html__( 'Ativar modelo 3D', 'jsc16-3d-custom-print' ) . '</h3>';
        echo '    <p class="description" style="margin-bottom: 15px;">' . esc_html__( 'Selecione o modelo 3D que pretende associar a este produto (ou deixe desativado):', 'jsc16-3d-custom-print' ) . '</p>';
        echo '    <div class="jsc16-3d-radio-group">';
        $class_nenhum = empty( $modelo_ativo ) ? 'ativo' : '';
        echo '      <label class="jsc16-3d-radio-btn ' . esc_attr( $class_nenhum ) . '">';
        echo '        <input type="radio" name="jsc16_3d_modelo_opcao" value="" ' . checked( $modelo_ativo, '', false ) . '> ';
        echo          esc_html__( 'Desativado', 'jsc16-3d-custom-print' );
        echo '      </label>';
        $class_mug = ( $modelo_ativo === 'mug' ) ? 'ativo' : '';
        echo '      <label class="jsc16-3d-radio-btn ' . esc_attr( $class_mug ) . '">';
        echo '        <input type="radio" name="jsc16_3d_modelo_opcao" value="mug" ' . checked( $modelo_ativo, 'mug', false ) . '> ';
        echo          esc_html__( 'Caneca personalizável', 'jsc16-3d-custom-print' );
        echo '      </label>';
        $class_tile = ( $modelo_ativo === 'tile' ) ? 'ativo' : '';
        echo '      <label class="jsc16-3d-radio-btn ' . esc_attr( $class_tile ) . '">';
        echo '        <input type="radio" name="jsc16_3d_modelo_opcao" value="tile" ' . checked( $modelo_ativo, 'tile', false ) . '> ';
        echo          esc_html__( 'Azulejo personalizável', 'jsc16-3d-custom-print' );
        echo '      </label>';
        echo '    </div>';
        echo '    <div style="margin-top: 20px; padding: 12px 15px; background: #f0f6fc; border-left: 4px solid #2271b1;">';
        echo '      <strong>' . esc_html__( 'Precisa de adicionar os seus próprios modelos 3D personalizados?', 'jsc16-3d-custom-print' ) . '</strong><br>';
        echo '      <span>' . esc_html__( 'Para atualizar para a versão PRO ou solicitar mais modelos, entre em contacto: ', 'jsc16-3d-custom-print' ) . '<strong>jscoding.contact@gmail.com</strong></span>';
        echo '    </div>';
        echo '  </div>';
        echo '</div>';
    }
    public static function salvar_configuracao_produto_3d( $post_id ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! isset( $_POST['jsc16_3d_produto_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['jsc16_3d_produto_nonce'] ) ), 'jsc16_3d_salvar_produto' ) ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        if ( isset( $_POST['jsc16_3d_modelo_opcao'] ) ) {
            $opcao = sanitize_text_field( wp_unslash( $_POST['jsc16_3d_modelo_opcao'] ) );
            update_post_meta( $post_id, '_jsc16_3d_modelo_selecionado', $opcao );
            if ( in_array( $opcao, array( 'mug', 'tile' ), true ) ) {
                $caminho_ficheiro = JSC16_3D_PATH . 'models/' . $opcao . '.json';        
                if ( file_exists( $caminho_ficheiro ) ) {
                    $json_bruto = file_get_contents( $caminho_ficheiro );
                    $dados_modelo = json_decode( $json_bruto, true );     
                    if ( json_last_error() === JSON_ERROR_NONE && is_array( $dados_modelo ) ) {
                        update_post_meta( $post_id, '_jsc16_3d_modelo_config', $dados_modelo );
                        return;
                    }
                }
            }
            delete_post_meta( $post_id, '_jsc16_3d_modelo_config' );
        }
    }
}
add_action( 'init', 'jsc16_3d_agendar_limpeza_orfaos' );
function jsc16_3d_agendar_limpeza_orfaos() {
    if ( ! wp_next_scheduled( 'jsc16_3d_cron_limpeza_orfaos' ) ) {
        wp_schedule_event( time(), 'daily', 'jsc16_3d_cron_limpeza_orfaos' );
    }
}
add_action( 'jsc16_3d_cron_limpeza_orfaos', 'jsc16_3d_executar_limpeza_orfaos' );
function jsc16_3d_executar_limpeza_orfaos() {
    global $wpdb;
    $upload_dir  = wp_upload_dir();
    $pasta_local = $upload_dir['basedir'] . '/pedidos-3d/';
    $apagados    = 0;
    if ( ! file_exists( $pasta_local ) ) {
        return 0;
    }
    $ficheiros = glob( $pasta_local . 'design_*' );
    if ( empty( $ficheiros ) ) {
        return 0;
    }
    $tempo_limite = 24 * 60 * 60;
    $agora        = time();
    $ids_ativos = array();
    $encomendas = wc_get_orders( array(
        'limit'  => -1,
        'status' => array( 'wc-pending', 'wc-processing', 'wc-on-hold', 'wc-completed' ),
    ) );
    foreach ( $encomendas as $encomenda ) {
        foreach ( $encomenda->get_items() as $item ) {
            $id_item = $item->get_meta( '_jsc16_3d_design_id' );
            if ( ! empty( $id_item ) ) {
                $ids_ativos[ $id_item ] = true;
            }
        }
    }
    foreach ( $ficheiros as $ficheiro ) {
        if ( ! is_file( $ficheiro ) ) {
            continue;
        }
        if ( ( $agora - filemtime( $ficheiro ) ) < $tempo_limite ) {
            continue;
        }
        $nome_base = basename( $ficheiro );
        $partes    = explode( '_', $nome_base );
        if ( count( $partes ) < 2 ) {
            continue;
        }
        $design_id = $partes[0] . '_' . $partes[1];
        if ( ! isset( $ids_ativos[ $design_id ] ) ) {
            wp_delete_file( $ficheiro );
            if ( ! file_exists( $ficheiro ) ) {
                $apagados++;
            }
        }
    }
    return $apagados;
}
register_deactivation_hook( JSC16_3D_PATH . 'jsc16-3d-custom-print.php', 'jsc16_3d_limpar_agendamento_desativacao' );
function jsc16_3d_limpar_agendamento_desativacao() {
    wp_clear_scheduled_hook( 'jsc16_3d_cron_limpeza_orfaos' );
}
function jsc16_3d_obter_estatisticas_ficheiros() {
    $upload_dir  = wp_upload_dir();
    $pasta_local = $upload_dir['basedir'] . '/pedidos-3d/';
    $stats = array(
        'associados'     => 0,
        'temporarios'    => 0,
        'expirados_24h'  => 0,
    );
    if ( ! file_exists( $pasta_local ) ) {
        return $stats;
    }
    $ficheiros = glob( $pasta_local . 'design_*' );
    if ( empty( $ficheiros ) ) {
        return $stats;
    }
    $ids_ativos = array();
    $encomendas = wc_get_orders( array(
        'limit'  => -1,
        'status' => array( 'wc-pending', 'wc-processing', 'wc-on-hold', 'wc-completed' ),
    ) );
    foreach ( $encomendas as $encomenda ) {
        foreach ( $encomenda->get_items() as $item ) {
            $id_item = $item->get_meta( '_jsc16_3d_design_id' );
            if ( ! empty( $id_item ) ) {
                $ids_ativos[ $id_item ] = true;
            }
        }
    }
    $tempo_limite = 24 * 60 * 60;
    $agora        = time();
    foreach ( $ficheiros as $ficheiro ) {
        if ( ! is_file( $ficheiro ) ) {
            continue;
        }
        $partes = explode( '_', basename( $ficheiro ) );
        if ( count( $partes ) < 2 ) {
            continue;
        }
        $design_id = $partes[0] . '_' . $partes[1];
        if ( isset( $ids_ativos[ $design_id ] ) ) {
            $stats['associados']++;
        } else {
            $stats['temporarios']++;
            if ( ( $agora - filemtime( $ficheiro ) ) >= $tempo_limite ) {
                $stats['expirados_24h']++;
            }
        }
    }
    return $stats;
}
JSC16_3D_Admin_Production::init();