<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
class JSC16_3D_Converter_Handler {
    public static function init() {
        add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'processar_cmyk_apos_pagamento' ), 10, 1 );
    }
        public static function processar_cmyk_apos_pagamento( $order_id ) {
        if ( ! class_exists( 'Imagick' ) ) {
            return __( 'Erro: Extensão Imagick não encontrada.', 'jsc16-3d-custom-print' );
        }
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return __( 'Erro: Encomenda não encontrada.', 'jsc16-3d-custom-print' );
        }
        $upload_dir  = wp_upload_dir();
        $pasta_local = $upload_dir['basedir'] . '/pedidos-3d/';
        $processados = 0;
        foreach ( $order->get_items() as $item_id => $item ) {
            $design_id = $item->get_meta( '_jsc16_3d_design_id' );
            if ( ! $design_id ) {
                continue;
            }
            $ficheiros = glob( $pasta_local . $design_id . '_original.*' );
            if ( empty( $ficheiros ) ) {
                /* translators: %s: Design unique ID */
                return sprintf( __( 'Erro: Ficheiro original (%s) não encontrado na pasta uploads.', 'jsc16-3d-custom-print' ), $design_id );
            }
            $caminho_original = $ficheiros[0];
            $produto_id = $item->get_product_id();
            $config_3d  = get_post_meta( $produto_id, '_jsc16_3d_modelo_config', true );
            $tela_w     = isset( $config_3d['frontend']['upload_cliente']['largura_minima_px'] ) ? intval( $config_3d['frontend']['upload_cliente']['largura_minima_px'] ) : 2000;
            $tela_h     = isset( $config_3d['frontend']['upload_cliente']['altura_minima_px'] ) ? intval( $config_3d['frontend']['upload_cliente']['altura_minima_px'] ) : 930;
            $pos_x   = round( floatval( $item->get_meta( '_jsc16_3d_x' ) ) );
            $pos_y   = round( floatval( $item->get_meta( '_jsc16_3d_y' ) ) );
            $final_w = round( floatval( $item->get_meta( '_jsc16_3d_largura_px' ) ) );
            $final_h = round( floatval( $item->get_meta( '_jsc16_3d_altura_px' ) ) );
            try {
                try {
                    $cliente_img = new Imagick( $caminho_original );
                } catch ( Exception $e_leitura ) {
                    $extensao = strtolower( pathinfo( $caminho_original, PATHINFO_EXTENSION ) );
                    $gd_img   = false;

                    if ( in_array( $extensao, array( 'jpg', 'jpeg' ), true ) && function_exists( 'imagecreatefromjpeg' ) ) {
                        $gd_img = @imagecreatefromjpeg( $caminho_original );
                    } elseif ( $extensao === 'png' && function_exists( 'imagecreatefrompng' ) ) {
                        $gd_img = @imagecreatefrompng( $caminho_original );
                    } elseif ( $extensao === 'webp' && function_exists( 'imagecreatefromwebp' ) ) {
                        $gd_img = @imagecreatefromwebp( $caminho_original );
                    }

                    if ( ! $gd_img ) {
                        throw $e_leitura;
                    }

                    $w      = imagesx( $gd_img );
                    $h      = imagesy( $gd_img );
                    $bg     = imagecreatetruecolor( $w, $h );
                    $branco = imagecolorallocate( $bg, 255, 255, 255 );
                    imagefilledrectangle( $bg, 0, 0, $w, $h, $branco );
                    imagecopy( $bg, $gd_img, 0, 0, 0, 0, $w, $h );
                    imagedestroy( $gd_img );
                    $cliente_img = new Imagick();
                    $cliente_img->newImage( $w, $h, new ImagickPixel( 'white' ) );
                    for ( $y = 0; $y < $h; $y++ ) {
                        $linha_rgb = array();
                        for ( $x = 0; $x < $w; $x++ ) {
                            $rgb         = imagecolorat( $bg, $x, $y );
                            $linha_rgb[] = ( $rgb >> 16 ) & 0xFF;
                            $linha_rgb[] = ( $rgb >> 8 ) & 0xFF;
                            $linha_rgb[] = $rgb & 0xFF;
                        }
                        $cliente_img->importImagePixels( 0, $y, $w, 1, 'RGB', Imagick::PIXEL_CHAR, $linha_rgb );
                        unset( $linha_rgb );
                    }
                    imagedestroy( $bg );
                }
                if ( $final_w > 0 && $final_h > 0 ) {
                    $cliente_img->resizeImage( $final_w, $final_h, Imagick::FILTER_LANCZOS, 1 );
                }
                $tela_final = new Imagick();
                $tela_final->newImage( $tela_w, $tela_h, new ImagickPixel( 'white' ) );
                $tela_final->compositeImage( $cliente_img, Imagick::COMPOSITE_OVER, $pos_x, $pos_y );
                $cliente_img->clear();
                $cliente_img->destroy();
                $tela_final->setImageUnits( Imagick::RESOLUTION_PIXELSPERINCH );
                $tela_final->setImageResolution( 300, 300 );
                $perfil_srgb = JSC16_3D_PATH . 'profiles/srgb.icc';
                $perfil_cmyk = JSC16_3D_PATH . 'profiles/default_cmyk.icc';
                if ( file_exists( $perfil_srgb ) && file_exists( $perfil_cmyk ) ) {
                    try {
                        $tela_final->profileImage( 'icc', file_get_contents( $perfil_srgb ) );
                        $tela_final->profileImage( 'icc', file_get_contents( $perfil_cmyk ) );
                    } catch ( Exception $e_icc ) {
                        $tela_final->transformImageColorspace( Imagick::COLORSPACE_CMYK );
                        update_option( 'jsc16_3d_usou_fallback_icc', '1' );
                    }
                } else {
                    $tela_final->transformImageColorspace( Imagick::COLORSPACE_CMYK );
                }
                $formatos_suportados = Imagick::queryFormats();
                $nome_ficheiro_final = $design_id . '_impressao_cmyk.tiff';
                if ( in_array( 'TIFF', $formatos_suportados, true ) ) {
                    $tela_final->setImageFormat( 'tiff' );
                    $tela_final->setImageCompression( Imagick::COMPRESSION_LZW );
                    $tela_final->writeImage( $pasta_local . $nome_ficheiro_final );
                } else {
                    self::gravar_tiff_cmyk_nativo( $pasta_local . $nome_ficheiro_final, $tela_final, $tela_w, $tela_h );
                    update_option( 'jsc16_3d_usou_fallback_php', '1' );
                }
                $tela_final->clear();
                $tela_final->destroy();
                $item->update_meta_data( '_jsc16_3d_ficheiro_cmyk', $nome_ficheiro_final );
                $item->save();
                $processados++;

            } catch ( Exception $e ) {
                return __( 'Erro Imagick: ', 'jsc16-3d-custom-print' ) . $e->getMessage();
            }
        }
        if ( $processados > 0 ) {
            return 'sucesso';
        }
        return __( 'Aviso: Nenhum item com design 3D encontrado nesta encomenda.', 'jsc16-3d-custom-print' );
    }
    private static function gravar_tiff_cmyk_nativo( $caminho_destino, $imagick_obj, $largura, $altura ) {
        $tamanho_dados = $largura * $altura * 4;
        $offset_ifd    = 8;
        $num_tags      = 11;
        $offset_extras = $offset_ifd + 2 + ( $num_tags * 12 ) + 4;
        $offset_bits   = $offset_extras;
        $offset_xres   = $offset_bits + 8;
        $offset_yres   = $offset_xres + 8;
        $offset_imagem = $offset_yres + 8;
        $conteudo_binario = "II" . pack( 'vV', 42, $offset_ifd );
        $conteudo_binario .= pack( 'v', $num_tags );
        $conteudo_binario .= pack( 'vvVV', 256, 4, 1, $largura );
        $conteudo_binario .= pack( 'vvVV', 257, 4, 1, $altura );
        $conteudo_binario .= pack( 'vvVV', 258, 3, 4, $offset_bits );
        $conteudo_binario .= pack( 'vvVV', 259, 3, 1, 1 );
        $conteudo_binario .= pack( 'vvVV', 262, 3, 1, 5 );
        $conteudo_binario .= pack( 'vvVV', 273, 4, 1, $offset_imagem );
        $conteudo_binario .= pack( 'vvVV', 277, 3, 1, 4 );
        $conteudo_binario .= pack( 'vvVV', 278, 4, 1, $altura );
        $conteudo_binario .= pack( 'vvVV', 279, 4, 1, $tamanho_dados );
        $conteudo_binario .= pack( 'vvVV', 282, 5, 1, $offset_xres );
        $conteudo_binario .= pack( 'vvVV', 283, 5, 1, $offset_yres );
        $conteudo_binario .= pack( 'V', 0 );
        $conteudo_binario .= pack( 'vvvv', 8, 8, 8, 8 );
        $conteudo_binario .= pack( 'VV', 300, 1 );
        $conteudo_binario .= pack( 'VV', 300, 1 );
        for ( $y = 0; $y < $altura; $y++ ) {
            $linha_pixels      = $imagick_obj->exportImagePixels( 0, $y, $largura, 1, 'CMYK', Imagick::PIXEL_CHAR );
            $conteudo_binario .= pack( 'C*', ...$linha_pixels );
            unset( $linha_pixels );
        }
        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        WP_Filesystem();
        global $wp_filesystem;
        if ( $wp_filesystem ) {
            $wp_filesystem->put_contents( $caminho_destino, $conteudo_binario, FS_CHMOD_FILE );
        }
        unset( $conteudo_binario );
    }
}
JSC16_3D_Converter_Handler::init();
