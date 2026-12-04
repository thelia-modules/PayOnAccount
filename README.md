# Pay on account

A payment module for Thelia 3.5 or later: the customer orders now and pays the shop later.

Nothing is taken when the order is placed and the order stays unpaid, as with a cheque. Everything else is done by the trade terms of the core:

- **Who may use it.** Only a customer whose trade terms carry a credit limit is offered the module, and only while their account is not blocked and what is left of the limit covers the cart. The module decides none of it.
- **The outstanding.** The core flags the order as outstanding when it is placed with this module, and counts it until it is settled.
- **The due date.** The core calculates it when the order is invoiced, from the payment delay of the terms.

The confirmation page of the front office reminds the buyer when payment is due (the date when it is known, otherwise "30 days from the invoice date" or "from the end of the month"). It never shows an amount, a limit or an outstanding.

## Installation

```bash
composer require thelia/pay-on-account-module
php Thelia module:activate PayOnAccount
```

The module needs Thelia core 3.5.0 or later, and ships inactive: it only makes sense once the shop has set up the trade terms of the customers who may pay on account.

## Giving a customer the right to pay on account

The module has no screen of its own. In the back office:

1. Create a set of trade terms with a **credit limit** (a set with no limit gives no right to pay on account), the payment delay in days and where it starts (invoice date or end of month).
2. Assign the set to a customer, to a customer group or to a company.
3. Activate this module. The customer is offered it at checkout until the credit limit is reached.

A set of trade terms can also allow or deny the module explicitly, like any other payment module.

## Tests

Integration tests run from the root of a Thelia 3.5 checkout the module is installed in (`local/modules/PayOnAccount`), against the test database, without the variables of a CDN setup:

```bash
php -d memory_limit=-1 vendor/bin/phpunit -c local/modules/PayOnAccount/phpunit.xml.dist
```

They activate the module in the test database on first run.
