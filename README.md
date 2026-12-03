# YMLK SKU Search

Lets customers find products by SKU in the WooCommerce site search, including variation SKUs.

Developed by [YMLK Technologies](https://ymlktechnologies.com).

## Install

Download the latest zip from `dist/` and upload it in **WordPress → Plugins → Add New → Upload Plugin**.

## Automatic updates

Every site with this plugin reads `update.json` from this public repository and shows new versions on its Plugins page like any other update.

## Releasing a new version

1. Change the code in `ymlk-sku-search/` and raise the version in the plugin header and in the `init()` call.
2. Build `dist/ymlk-sku-search-<version>.zip` (the zip contains the `ymlk-sku-search/` folder).
3. Update `update.json` and push to `main`.
