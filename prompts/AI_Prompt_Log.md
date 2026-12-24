# AI prompt log

This log covers one Codex conversation, beginning with an existing Laravel billing project. It includes the prompts in chronological order, with the original spelling and pasted text. The headings describe each request. Earlier development sessions are outside this record.

## 1. Understand the task

```text
go through the task pdf and explain what features i need to build. also suggest the order to implement them
```

## 2. Project setup

```text
check the existing laravel project and setup the missing files and env. dont overwrite anything thats already working
```

## 3. Database structure

```text
design the database tables for products customers orders and order items. make sure one order can have multiple products
```

## 4. Product management

```text
implement product listing and management with product name code price tax percentage and available stock
```

## 5. Customer lookup

```text
in billing page when i enter customer email check whether the customer already exists and fill the details if found. if its a new customer allow me to enter name
```

## 6. Billing page

```text
create a simple billing screen where i can select products add quantity remove items and see the total amount
```

## 7. Cart calculations

```text
update subtotal tax and grand total whenever quantity changes. also validate quantity.
```

## 8. Stock validation

```text
check stock again in backend during checkout.
```

## 9. Order creation

```text
when generate bill is clicked save the order with its items and deduct the stock. use database transaction so if something fails it should rollback everything
```

## 10. Concurrent stock updates

```text
fix multiple billing counters using same stock.need to prevent two orders from selling the same available stock at the same time
```

## 11. Order item details

```text
make sure old orders keep the product name price and tax value from the time of purchase even if i edit the product later
```

## 12. Low stock products

```text
add get products below a configurable stock threshold. use 10 as default and check the boundary condition
```

## 13. Customer order history

```text
add fetch customer order history using email. show latest orders first and use pagination
```

## 14. Receipt page

```text
after successful checkout redirect to a separate bill page and show order details customer details items subtotal tax and grand total
```

## 15. PDF receipt

```text
add option to download the bill as pdf. use the saved order details for the receipt
```

## 16. Payment balance

```text
add amount received and balance calculation in the billing flow. show payment balance in receipt 
```

## 17. Email queue

```text
after order creation dispatch a queued job to simulate sending the order confirmation email with the receipt pdf attached. no real smtp 
```

## 18. Queue configuration

```text
check queue configuration and tell me how to run the worker locally. make sure the job is dispatched only after the order transaction is committed
```

## 19. UI improvements

```text
review ui and check if anything important is missing for a cashier to use it easily. improve the navigation and add clear option to start a new order
```

## 20. Notifications

```text
add toast notifications for successful order creation validation errors and other errors. change position to top right
```

## 21. Product search

```text
add search to the product selection dropdown
```

## 22. Testing

```text
add tests for order creation stock deduction insufficient stock tax calculation customer lookup and low stock api.
```

## 23. Fix issues

```text
run tests and review the code for any issues.don't fix it just let me know
```

## 24. Deployment

```text
help me prepare this laravel project for railway deployment.
```

## 25. README

```text
update readme with setup steps database migration seeding test command queue worker command and api endpoints etc.
```

## 26. Final requirement check

```text
go through the task requirements and check is anything missing.
```

## 27. Prompt log update

```text
generate prompt log
```
## 28. Final Checklist

```text
finally check once we meet all requirements 
```
