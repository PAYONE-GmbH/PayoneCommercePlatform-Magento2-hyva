# PAYONE Commerce Platform for Magento 2 – Hyvä

Adapter of the [PAYONE Commerce Platform module for Magento 2](https://github.com/PAYONE-GmbH/PAYONE-Commerce-Platform-Magento2-Plugin) (`Payone_CommercePlatform`) for [Hyvä Checkout](https://www.hyva.io/hyva-checkout.html) and Hyvä themes. The PAYONE module itself contains the payment logic and the Luma frontend; this module adds the Hyvä frontend: the payment methods in Hyvä Checkout and the PayPal Express buttons in Hyvä themes.

## Requirements
* PAYONE Commerce Platform module for Magento 2 (`payone-gmbh/commerce-platform-magento-2`)
* Hyvä Checkout 3.x (`hyva-themes/magento2-hyva-checkout`) and the Hyvä theme module (`hyva-themes/magento2-theme-module`)
* PHP 8.3 or higher

## Installation
```
composer require payone-gmbh/commerce-platform-magento-2-hyva-checkout
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento hyva:config:generate   # then rebuild the Tailwind CSS of the Hyvä theme
```
If Hyvä Checkout is not enabled, `setup:upgrade` disables this module again.

## Payment methods in Hyvä Checkout
| Payment method | Status |
|---|---|
| Wero | available (redirect) |
| SEPA Direct Debit | available |
| PayPal | available: "Place Order" redirects to PayPal; with the PayPal JavaScript SDK enabled also the PayPal buttons |
| Credit card, Google Pay, Apple Pay, Secured Invoice, Secured Direct Debit, Pay in Store | planned |

## PayPal Express in Hyvä themes
* Cart page: the button of the PAYONE module (shortcut buttons) gets the Alpine.js template of this module (`Plugin\Express\UseHyvaButtonTemplate`).
* Cart drawer (minicart): `view/frontend/layout/hyva_default.xml` adds the button to `cart-drawer.shortcut-buttons`.
* Same flow as in Luma: PayPal buttons of the JavaScript SDK (popup, shipping costs per delivery country, review page of the shop), the link to the redirect if the SDK can not be loaded. Shown where it is enabled in the PayPal Express settings of the PAYONE module.
* Not yet for Hyvä themes in strict CSP mode (PayPal SDK in an iframe, `hyva-themes/magento2-csp-in-context-payment`).

## How it works (checkout)
* `view/frontend/layout/hyva_checkout_components.xml`: renderers of the methods below `checkout.payment.methods` (alias = payment method code), message of a cancelled payment above the methods.
* `view/frontend/templates/checkout/page/js/payment-methods.phtml`: JavaScript of the methods (`hyvaCheckout.payment.registerMethod`). The input (e.g. IBAN) is posted to `payone_cp_hyva/payment/data` and assigned to the quote payment by the PAYONE module, then Hyvä places the order.
* `Service\PlaceOrderService`: after the order is placed the customer continues with `payone_cp/onepage/redirect` of the PAYONE module – to the payment provider or to the success page, as in the Luma checkout.
* PayPal buttons (JavaScript SDK): the order is placed in the `createOrder` callback (`payone_cp_hyva/order/place`, then `payone_cp/paypal/sdkOrder` of the PAYONE module).

## Unit tests
Run from the Magento root with the module in `app/code/Payone/CommercePlatformHyvaCheckout`:
```
vendor/bin/phpunit -c app/code/Payone/CommercePlatformHyvaCheckout/phpunit.xml.dist
```

## License
MIT, see [LICENSE](LICENSE).
