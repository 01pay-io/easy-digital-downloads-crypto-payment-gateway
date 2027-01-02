[![Easy Digital Downloads crypto payment gateway by 01Pay](.github/banner.png)](https://01pay.io/integrations/easy-digital-downloads/)

# Easy Digital Downloads crypto payment gateway

Sell files, software and other digital products on WordPress for crypto. The download link opens only after the network has confirmed the payment, so nothing leaves your store unpaid.

**[Download 01pay-edd.zip](https://github.com/01pay-io/easy-digital-downloads-crypto-payment-gateway/releases/latest/download/01pay-edd.zip)** · [Setup guide](https://01pay.io/integrations/easy-digital-downloads/) · [Create an account](https://app.01pay.io/?lang=en#register) · [API reference](https://app.01pay.io/docs)

| | |
|---|---|
| Works with | Easy Digital Downloads 3, PHP 7.4+ |
| Version | 1.7.0 |
| Coins | USDT, USDC, BTC, ETH, SOL, BNB, TRX, LTC, DOGE and others on 24 networks |
| Fee | 0.4% of each credited payment, no monthly cost |
| Chargebacks | None: a confirmed crypto transfer cannot be reversed |
| License | GPL-3.0-or-later |

## How it works

1. The buyer chooses 01Pay in Easy Digital Downloads and gets to the payment page.
2. They pick a coin and a network and pay from any wallet by address or QR code. The amount holds for 60 minutes.
3. 01Pay confirms the transfer in the network and notifies the plugin. Easy Digital Downloads marks the order as paid.

The money goes to your 01Pay balance in dollars. On EVM networks and Solana you can also have it sent [straight to your own wallet](https://01pay.io/non-custodial-crypto-payment-gateway/).

## Install

1. Download `01pay-edd.zip`.
2. In WordPress open **Plugins → Add New → Upload Plugin**, choose the file and activate it.
3. Go to **Downloads → Settings → Payments** and turn on 01Pay.
4. Paste the gateway address, API key and webhook secret.
5. Buy an inexpensive product and check that the file link arrives.

You need three things from the [01Pay dashboard](https://app.01pay.io):

| Setting | Where to get it |
|---|---|
| Gateway address | `https://app.01pay.io` |
| API key | **API keys**, with two permissions: create and read invoices. Withdrawal rights are not needed |
| Webhook secret | **Webhooks**, the signing secret |

## Store currency

Prices may be in euros, zlotys, liras and more than 130 other currencies. Leave the rate field empty: 01Pay converts the order at the current rate, and the buyer sees your price and the exact amount in the coin.

To use your own rate, enter how many dollars one unit of your currency is worth, for example `1.08` for the euro. You also need it for a currency that is not in the [list](https://01pay.io/docs/#currencies).

## Good to know

- Buyers do not need an account: Easy Digital Downloads sends the email with the file link.
- A crypto payment has no chargebacks, which matters for goods that cannot be taken back.
- No webhook address to set up: the plugin sends its own with every order.

## Minimum amounts

| Coin | Network | Invoices from |
|---|---|---|
| USDT, USDC | Polygon | $1 |
| USDT, USDC, BNB | BNB Smart Chain | $2 |
| USDT, USDC, SOL | Solana | $2 |
| USDC, ETH | Base | $1 / $2 |
| USDT | TRON (TRC-20) | $10 |
| BTC | Bitcoin Lightning | $1 |
| BTC | Bitcoin | $20 |
| LTC, DOGE, BCH, DASH | own networks | $5 |
| ETH | Ethereum | $20 |

The [full list of coins and networks](https://01pay.io/accept/) is on the site.

## When the order counts as paid

A buyer coming back to the site proves nothing, so the plugin does not rely on it:

- The webhook is signed with HMAC-SHA256. The plugin checks the signature and refuses a request older than five minutes.
- It then ignores the body and reads the payment from the API itself.
- The order closes only if the payment is confirmed, the number matches and the amount is not lower than required.
- A repeated webhook does not pay twice. Money that arrives after the time ran out is credited to your balance, and what to do with the order is up to you.

## If something does not work

| What happens | What to check |
|---|---|
| The payment button shows an error | The gateway address, the API key and its two permissions |
| The payment went through but the order did not close | Your site opens from the internet over https; the signing secret was copied in full |
| A coin is missing | The amount is at least the coin's minimum |

## FAQ

### Does it work with EDD Recurring?

No. Crypto has no automatic charges; the buyer approves every payment.

### How is it different from the WooCommerce plugin?

It is made for Easy Digital Downloads only. For WooCommerce there is a [separate plugin](https://github.com/01pay-io/woocommerce-crypto-payment-gateway).

### Can I refund a buyer?

Yes. You send the transfer from your own wallet and mark the refund in the order by hand.

### Do I need to be a developer?

No. You upload the plugin, paste a key and a secret, and make a test payment.

### How much does it cost?

The plugin is free. 01Pay takes 0.4% of each credited payment. See [pricing](https://01pay.io/pricing/).

## Help

Bugs and ideas: open an issue, without API keys and customer data. Your account or a payment: [support@01pay.io](mailto:support@01pay.io). Vulnerabilities: see [SECURITY.md](SECURITY.md).

## More from 01Pay

- Shops: [WooCommerce](https://github.com/01pay-io/woocommerce-crypto-payment-gateway) · [PrestaShop](https://github.com/01pay-io/prestashop-crypto-payment-gateway) · [Magento 2](https://github.com/01pay-io/magento-2-crypto-payment-gateway) · [OpenCart](https://github.com/01pay-io/opencart-crypto-payment-gateway) · [Paid Memberships Pro](https://github.com/01pay-io/paid-memberships-pro-crypto-payment-gateway)
- Hosting billing: [WHMCS](https://github.com/01pay-io/whmcs-crypto-payment-gateway) · [Blesta](https://github.com/01pay-io/blesta-crypto-payment-gateway) · [WISECP](https://github.com/01pay-io/wisecp-crypto-payment-gateway) · [FOSSBilling](https://github.com/01pay-io/fossbilling-crypto-payment-gateway) · [Paymenter](https://github.com/01pay-io/paymenter-crypto-payment-gateway)
- Forums and game servers: [XenForo](https://github.com/01pay-io/xenforo-crypto-payment-gateway) · [Invision Community](https://github.com/01pay-io/invision-community-crypto-payment-gateway) · [Azuriom](https://github.com/01pay-io/azuriom-crypto-payment-gateway)
- SDKs: [Node.js and TypeScript](https://github.com/01pay-io/crypto-payment-gateway-nodejs) · [Python](https://github.com/01pay-io/crypto-payment-gateway-python) · [PHP](https://github.com/01pay-io/crypto-payment-gateway-php) · [Laravel](https://github.com/01pay-io/crypto-payment-gateway-laravel) · [Go](https://github.com/01pay-io/crypto-payment-gateway-go) · [C# and .NET](https://github.com/01pay-io/crypto-payment-gateway-dotnet) · [Java and Kotlin](https://github.com/01pay-io/crypto-payment-gateway-java) · [Ruby](https://github.com/01pay-io/crypto-payment-gateway-ruby)
- Telegram bots: [Python](https://github.com/01pay-io/telegram-crypto-payments-python) · [Node.js](https://github.com/01pay-io/telegram-crypto-payments-nodejs)
- [MCP server for AI agents](https://github.com/01pay-io/crypto-payments-mcp-server) · [Postman collection](https://github.com/01pay-io/crypto-payment-api-postman)

## License

[GPL-3.0-or-later](LICENSE). Made by [01Pay](https://01pay.io). Easy Digital Downloads is a trademark of its owner, who is not affiliated with this plugin.
