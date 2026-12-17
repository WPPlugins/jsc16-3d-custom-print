=== JSCoding16 3D Print Studio for WooCommerce ===
Contributors: jscoding16
Tags: woocommerce, 3d, web-to-print, cmyk, print-on-demand
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://gnu.org

Interactive 3D product image customizer for WooCommerce with automated print-ready TIFF/CMYK file generation.

== Description ==

**3D Product Image Customizer & CMYK Workflow** turns your WooCommerce store into an interactive Web-to-Print and Print-on-Demand platform. Customers can upload their own images, adjust scale and position on a 2D canvas, and preview the final result in real time on a 3D product model before placing an order.

Once an order is approved, the plugin automatically prepares a complete production package for your print shop or fulfillment team:

* **Interactive 3D Preview:** Real-time rendering powered by Three.js with rotation controls and zoom.
* **2D Canvas Editor:** Easy drag-and-zoom positioning with automatic low-resolution image warnings to prevent pixelation.
* **Ready-to-Print TIFF/CMYK:** Server-side conversion to CMYK color space in high-resolution TIFF format using PHP Imagick.
* **Complete Production Queue:** Dedicated WooCommerce admin dashboard displaying the 3D mockup, 2D layout coordinates, original customer image, and print-ready TIFF/CMYK file.
* **Included 3D Models:** Comes ready out of the box with a 15x15 cm flat ceramic tile and a standard cylindrical/conical mug.

== Screenshots ==

1. Shop with personalize product buttons.
2. Interactive 3D product preview with zoom and rotation on the WooCommerce product page.
3. WooCommerce product data tab to enable 3D models.
4. 3D Production admin dashboard with order queue, 3D mockup, and print-ready TIFF/CMYK download.

== Installation ==

1. Ensure your server has the **PHP Imagick** extension enabled (required for TIFF/CMYK conversion).
2. Upload the plugin folder to `/wp-content/plugins/` or install it directly via the WordPress Plugins screen.
3. Activate the plugin through the **Plugins** menu in WordPress.
4. Go to **3D Production** in your WordPress admin menu to configure your 3D model JSON settings and manage incoming custom orders.

== Frequently Asked Questions ==

= What server extensions are required? =
Your web hosting must have the **PHP Imagick** extension installed and active to convert customer RGB designs into print-ready TIFF/CMYK files.

= How do I enable the 3D Customizer on a WooCommerce product? =
1. Edit any WooCommerce product, scroll down to the **Product Data** panel, and open the **3D Model** tab.
2. Activate the 3D model customizer for your product.
3. Save the product. A **Personalize** button will automatically appear on the product page.

= Where do I download the print-ready CMYK files after a customer places an order? =
Open **3D Production** in your WordPress admin sidebar. Each custom order displays the 3D preview, the 2D layout, the coordinates, the customer's original file, and a direct download link for the converted **TIFF/CMYK** file.

= Which 3D models are included? =
The plugin includes two ready-to-use 3D models: a 15x15 cm ceramic tile (`tile.glb`) and a standard mug (`mug.glb`, approx. 8 cm diameter x 9.5 cm height).

= Who is responsible for the copyright of uploaded images and 3D models? =
Store owners and end customers are solely responsible for ensuring they hold the legal rights and permissions for any images or 3D models uploaded and printed through the store.

== Third-Party Libraries & Assets ==

This plugin bundles the following open-source libraries and 3D assets:

* **Three.js (`three.core.js`, `three.module.js`, `GLTFLoader.js`, `DRACOLoader.js`, `RoomEnvironment.js`, `BufferGeometryUtils.js`, `SkeletonUtils.js`)** – JavaScript 3D library and official addons (version r187) licensed under the MIT License. Source: https://github.com
* **Draco 3D Data Compression (`draco_decoder.js`, `draco_decoder.wasm`, `draco_wasm_wrapper.js`)** – 3D geometric mesh compression library by Google, licensed under the Apache License 2.0. Source: https://github.com
* **Artifex sRGB & CMYK ICC Profiles (`srgb.icc`, `default_cmyk.icc`)** – Open-source ICC color profiles by Artifex Software (Ghostscript), licensed under AGPLv3 / GPL-compatible terms. Source: https://ghostscript.com
* **Included 3D Models (`mug.glb`, `tile.glb`)** – Original 3D models created by the plugin author, licensed under Creative Commons Attribution-ShareAlike 4.0 International (CC BY-SA 4.0).


== Changelog ==

= 0.1.0 =
* Initial release with interactive 3D preview, 2D canvas editor, and automated TIFF/CMYK print file generation for mugs and ceramic tiles.
