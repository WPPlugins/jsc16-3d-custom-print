<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
class JSC16_3D_Cart_Handler {
    public static function init() {
        add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'guardar_design_no_carrinho' ), 10, 3 );
        add_filter( 'woocommerce_get_cart_item_from_session', array( __CLASS__, 'recuperar_design_da_sessao' ), 10, 2 );
        add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'salvar_design_no_pedido' ), 10, 4 );
    }
    public static function guardar_design_no_carrinho( $cart_item_data, $product_id, $quantity ) {
        if ( ! isset( $_POST['jsc16_3d_cart_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['jsc16_3d_cart_nonce'] ) ), 'jsc16_3d_add_to_cart_action' ) ) {
            return $cart_item_data;
        }
        if ( isset( $_POST['jsc16_3d_design_id'] ) ) {
            $cart_item_data['jsc16_3d_design_id']   = sanitize_text_field( wp_unslash( $_POST['jsc16_3d_design_id'] ) );
            $cart_item_data['jsc16_3d_x']           = isset( $_POST['jsc16_3d_x'] ) ? floatval( wp_unslash( $_POST['jsc16_3d_x'] ) ) : 0;
            $cart_item_data['jsc16_3d_y']           = isset( $_POST['jsc16_3d_y'] ) ? floatval( wp_unslash( $_POST['jsc16_3d_y'] ) ) : 0;
            $cart_item_data['jsc16_3d_largura_px']  = isset( $_POST['jsc16_3d_largura_px'] ) ? floatval( wp_unslash( $_POST['jsc16_3d_largura_px'] ) ) : 0;
            $cart_item_data['jsc16_3d_altura_px']   = isset( $_POST['jsc16_3d_altura_px'] ) ? floatval( wp_unslash( $_POST['jsc16_3d_altura_px'] ) ) : 0;
            $cart_item_data['jsc16_3d_zoom_factor'] = isset( $_POST['jsc16_3d_zoom_factor'] ) ? floatval( wp_unslash( $_POST['jsc16_3d_zoom_factor'] ) ) : 0;
        }
        return $cart_item_data;
    }
    public static function recuperar_design_da_sessao( $cart_item, $values ) {
        if ( isset( $values['jsc16_3d_design_id'] ) ) {
            $cart_item['jsc16_3d_design_id']   = $values['jsc16_3d_design_id'];
            $cart_item['jsc16_3d_x']           = $values['jsc16_3d_x'];
            $cart_item['jsc16_3d_y']           = $values['jsc16_3d_y'];
            $cart_item['jsc16_3d_largura_px']  = $values['jsc16_3d_largura_px'];
            $cart_item['jsc16_3d_altura_px']   = $values['jsc16_3d_altura_px'];
            $cart_item['jsc16_3d_zoom_factor'] = $values['jsc16_3d_zoom_factor'];
        }

        return $cart_item;
    }
    public static function salvar_design_no_pedido( $item, $cart_item_key, $values, $order ) {
        if ( isset( $values['jsc16_3d_design_id'] ) ) {
            $item->update_meta_data( '_jsc16_3d_design_id', $values['jsc16_3d_design_id'] );
            $item->update_meta_data( '_jsc16_3d_x', $values['jsc16_3d_x'] );
            $item->update_meta_data( '_jsc16_3d_y', $values['jsc16_3d_y'] );
            $item->update_meta_data( '_jsc16_3d_largura_px', $values['jsc16_3d_largura_px'] );
            $item->update_meta_data( '_jsc16_3d_altura_px', $values['jsc16_3d_altura_px'] );
            $item->update_meta_data( '_jsc16_3d_zoom_factor', $values['jsc16_3d_zoom_factor'] );
        }
    }
}
JSC16_3D_Cart_Handler::init();