---
title: Payment gateways
description: Adyen, Mollie, PayPal and Stripe payment gateways for your Sylius shop.
sidebar:
  order: 2
---

Added and removed with the same commands:

```bash
castor sylius:add stripe
castor sylius:remove paypal
```

| Plugin | Package                        | Description                                                                      | License |
|--------|--------------------------------|----------------------------------------------------------------------------------|---------|
| adyen  | `sylius/adyen-plugin`          | Adyen payment gateway (cards, Apple Pay, Google Pay...), by Sylius               | `MIT`   |
| mollie | `sylius/mollie-plugin`         | Mollie payment gateway (cards, iDEAL, Bancontact, Klarna...), by Sylius          | `MIT`   |
| paypal | `sylius/paypal-plugin`         | PayPal payment gateway (PayPal Commerce Platform), by Sylius                     | `MIT`   |
| stripe | `flux-se/sylius-stripe-plugin` | Stripe payment gateway (Checkout, Payment Element, express checkout), by FLUX-SE | `MIT`   |

Once a gateway is added, create its payment method in the admin (**Configuration > Payment methods**) with your
account credentials. `castor docker:service:install sylius` also asks which payment gateways the new shop should have
(all of them by default): Sylius-Standard 2.3+ already requires Adyen, Stripe, Mollie and PayPal, so the ones you do
not pick are removed with `sylius:remove`, and the picked ones it lacks are added with `sylius:add`.

`adyen` installs `sylius/adyen-plugin`, after the `refund` plugin it requires (see
[Plugin dependencies](index.md#plugin-dependencies)): its contrib recipe imports its
config and routes, imports the plugin assets in the shop and admin entrypoints and adds the Adyen Web drop-in
(`@adyen/adyen-web`); the install wires the commodity code onto the `ProductVariant` entity, runs the plugin migrations
and builds the assets. Apple Pay and Google Pay are enabled in your Adyen Customer Area, then shown by the drop-in and the
express checkout buttons of the cart and product pages. The plugin sends telemetry data to Sylius (see its
`TELEMETRY_POLICY.md`). `sylius:remove adyen` rolls back its migrations and keeps the Refund plugin: remove both with
`castor sylius:remove adyen refund`.
