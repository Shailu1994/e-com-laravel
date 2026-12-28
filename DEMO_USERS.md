# Demo users

Every account uses the password `password`. Email addresses are already verified, so you can pass the `verified` middleware immediately.

Sign in at `/login`, then open the dashboard. The sidebar lists the shop and one page for each architecture topic.

| Role | Name | Email | What to try |
| --- | --- | --- | --- |
| Super admin | Super Admin | superadmin@example.com | Every gate allows the action, including the queue worker on `/showcase/queues`. |
| Admin | Asha Admin | admin@example.com | Same permissions as super admin, granted through the role instead of `Gate::before`. |
| Catalog manager | Kabir Catalog | catalog@example.com | Open any product and change stock. Catalogue management is allowed. Placing an order is denied. |
| Support agent | Meera Agent | agent@example.com | Open Support, then Live chat. Agent is a member of each customer support thread and can see every order. |
| Customer | Riya Customer | customer@example.com | Add a product, check out, then open Support and talk in Live chat. |
| Customer | Arjun Customer | customer2@example.com | Second customer. Orders and the support thread stay separate from Riya. |
| Customer | Test User | test@example.com | Existing chat user. Also a customer. |
| Customer | Alice Chat | alice@example.com | Member of the seeded group chat. |
| Customer | Bob Chat | bob@example.com | Member of the seeded group chat. |

## Support conversation

1. Sign in as `customer@example.com`.
2. Open **Support** and choose **Talk to an agent**. That creates a chat and adds Meera Agent.
3. Open **Live chat** and send a message.
4. Sign out, sign in as `agent@example.com`, and open **Live chat**. The same thread is in the agent inbox.

## Checkout and the queue

1. As `customer@example.com`, place an order.
2. The order page shows `order.placed` and `pipeline.queued`. Status stays **Placed** until the jobs run.
3. Sign in as `admin@example.com`, open **Queues**, and choose **Process queued jobs**.
4. Refresh the order. Status moves to **Fulfilled** after the confirmation job and the fulfillment job both run. Run the button again if the chain still has a job waiting.

## Permissions

| Permission | Customer | Agent | Catalog | Admin |
| --- | --- | --- | --- | --- |
| catalog.view | yes | yes | yes | yes |
| catalog.manage | | | yes | yes |
| orders.place | yes | | | yes |
| orders.view-own | yes | | | yes |
| orders.view-any | | yes | yes | yes |
| support.open | yes | yes | | yes |
| support.handle | | yes | | yes |
| users.view | | | | yes |
| queues.manage | | | | yes |
| architecture.view | yes | yes | yes | yes |

Super admin has every permission and also bypasses gates.
