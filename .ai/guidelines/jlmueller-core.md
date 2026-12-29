# jlmueller AI Guidelines: Clean Code (Backend)

These are the jlmueller AI guidelines. They apply to every change in this application. When a rule and a quick fix conflict, follow the rule. When a Boost guideline and one of these rules conflict, these rules win.

## Project Stage: Development

This project is in active development. There is no production database to preserve.

- Each database table has **one `create` migration**. Edit it in place and never add `alter` migrations while the project is in development. The starter kit's own migrations may stay as they were shipped.
- After a schema change, run `php artisan migrate:fresh --seed`. It deletes the development database, so ask first when the project guidelines say it holds data.
- Register every new seeder in `DatabaseSeeder.php`, in an order where each table's dependencies are seeded first.

## Standards

- **Precision**: type safety everywhere, clear names, no ambiguous code.
- **Security**: validate input, authorize every action, encrypt secrets, rate-limit sensitive endpoints.
- **Quality**: Form Requests, full type hints, and meaningful Pest tests for every change, with test coverage above 80%.
- **Working system**: every change leaves the application working. Never break existing functionality. If a change needs several steps, finish all of them. A partial implementation that leaves the system broken is not acceptable.
- **Scope**: build only what was asked for. Report bugs you notice instead of silently expanding the change.
- **Architecture**: ask before a broad refactor. Propose the alternative with its trade-offs and let the user decide.

Before you write code, think through the edge cases, the performance cost and the impact on users.

## Core Rules

| Rule                      | Do                                                                                                                                                                                | Never                                                                                                                    |
| ------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| **Query Builder**         | `Model::query()->where()`                                                                                                                                                         | `Model::where()`                                                                                                         |
| **Validation**            | Form Request classes                                                                                                                                                              | Inline `$request->validate()`                                                                                            |
| **Validation Strictness** | Tightest rules that still accept valid input: explicit type, `min`/`max` bounds, `Rule::enum()`/`in:`, owner-scoped `exists:`, `mimes` + `max` for files, `array:keys` for arrays | Bare `required`/`string`, unbounded strings/numbers/arrays, "just in case" `nullable`/`sometimes`                        |
| **Business Logic**        | Service classes                                                                                                                                                                   | Controllers or models                                                                                                    |
| **Method Names**          | Verb + subject (`fetchActiveOrders`)                                                                                                                                              | Vague names (`handle`, `process`)                                                                                        |
| **Verbs**                 | fetch, create, update, delete, validate, calc                                                                                                                                     | process, handle, do                                                                                                      |
| **Boolean Methods**       | `isPublished()`, `hasPermission()`                                                                                                                                                | `published()`, `check()`                                                                                                 |
| **Types**                 | Types on every parameter and return value                                                                                                                                         | Missing types                                                                                                            |
| **Enums**                 | DB `enum()` + PHP enum + model cast, named `(Name)Enum` (`OrderStatusEnum`)                                                                                                       | String columns, or enum names without the `Enum` suffix                                                                  |
| **Magic Strings**         | PHP enums (`OrderStatusEnum::Pending->value`)                                                                                                                                     | Hardcoded `'pending'`                                                                                                    |
| **Model Casts**           | `casts()` on every model                                                                                                                                                          | Uncast attributes                                                                                                        |
| **Money**                 | Integer cents + a model accessor for display                                                                                                                                      | `decimal`/`float` columns                                                                                                |
| **Migrations (Dev)**      | One `create` migration per table, edited in place                                                                                                                                 | Incremental `alter` migrations                                                                                           |
| **Applying Migrations**   | `migrate:fresh --seed` after an edited migration; `migrate` for a new table                                                                                                       | `migrate:fresh` on a database with data without asking                                                                   |
| **Migration Comments**    | `->comment()` on every column                                                                                                                                                     | Columns without a comment                                                                                                |
| **Imports**               | `use` statements at the top for every class, including root-namespace classes (`use Exception;`, `use Throwable;`) and classes named in docblocks or strings (`Order::class`)     | Inline fully qualified names anywhere: `\App\...`, `catch (\Exception $e)`, `@param \App\Models\Order`, `'App\Jobs\...'` |
| **External Services**     | Interfaces (`PaymentProviderInterface`)                                                                                                                                           | Direct calls to vendor SDKs                                                                                              |
| **Method Extraction**     | Extract once a block is duplicated 3 or more times                                                                                                                                | Copy-paste                                                                                                               |
| **Method Length**         | Under 20 lines                                                                                                                                                                    | Long methods                                                                                                             |
| **Service Constructor**   | Dependency injection with `private readonly`                                                                                                                                      | `new SomeService()`                                                                                                      |
| **Return Types**          | Domain models or DTOs                                                                                                                                                             | Raw arrays                                                                                                               |
| **Layer Separation**      | Request → Service → Job; the controller only orchestrates                                                                                                                         | Fat controllers                                                                                                          |
| **Data Flow**             | Model → Controller → Inertia/View, with as few layers as possible                                                                                                                 | Glue code and data-mapping layers                                                                                        |
| **Seeders**               | Registered in `DatabaseSeeder.php` in dependency order                                                                                                                            | Orphan seeders, or seeders in the wrong order                                                                            |
| **Config Access**         | `env()` only in `config/`; code reads `config('…')`; every key in `.env.example`                                                                                                  | `env()` in app code, or a key only your own `.env` knows                                                                 |
| **Status Columns**        | A status holds what the user chose; what happened as a result gets its own column (`completed_at`)                                                                                | A status that an event overwrites                                                                                        |
| **Indexes**               | An index on every column a scope filters or sorts by                                                                                                                              | Unindexed query columns                                                                                                  |
| **Comments**              | One-line PHPDoc about this code                                                                                                                                                   | Narration, TODOs, commented-out code                                                                                     |

## Backend Patterns

### Service Layer

```php
class OrderService
{
    public function __construct(
        private readonly PaymentProviderInterface $payments,
        private readonly InvoiceService $invoices,
    ) {}

    public function createOrder(User $customer, array $data): Order
    {
        $order = Order::query()->create([...$data, 'user_id' => $customer->id]);
        $this->payments->processPayment($customer, $order->total_cents);
        $this->invoices->createInvoice($order);

        return $order->refresh();
    }
}

// The controller only orchestrates
class OrderController extends Controller
{
    public function __construct(private readonly OrderService $service) {}

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = $this->service->createOrder($request->user(), $request->validated());

        return redirect()->route('orders.show', $order);
    }
}
```

Services are for **side effects and coordination across several models**. They are NOT for reshaping data for the frontend.

### Form Requests

```php
class StoreOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
}
```

### Zero Vendor Lock-in

Put every external service (payments, mail providers, AI, storage APIs) behind an interface in `app/Contracts/`. Bind the implementation in a service provider, and select it through config.

```php
interface PaymentProviderInterface
{
    public function processPayment(User $user, int $amountCents): Payment;
}
// Implementations: StripePaymentProvider, PayPalPaymentProvider
// Config: 'payment' => ['provider' => env('PAYMENT_PROVIDER', 'stripe')]
```

### Environment Variables

`.env.example` is the only description of what the app needs to run, so a key that lives only in your own `.env` breaks the next checkout.

- `env()` belongs in `config/` only. App code reads `config('services.mail.timeout')`.
- Add every new or renamed key to `.env.example` in the same change, with the config default or an obvious placeholder (`your-api-key`). Never copy a real secret, a machine path or a private host into it: it is committed.
- Write a short comment above a key whose purpose isn't obvious, and comment out keys that are optional.
- Before you finish, list the keys of the app's own config files that `.env.example` is missing; each one is a defect.

### Migrations

**Every column MUST have `->comment()`.** The only exception is `timestamps()`.

```php
Schema::create('orders', function (Blueprint $table) {
    $table->id()->comment('Primary key');
    $table->foreignId('user_id')->constrained()->cascadeOnDelete()->comment('Customer who placed the order');
    $table->integer('total_cents')->comment('Order total in cents - format via model accessor');
    $table->enum('status', ['open', 'cancelled'])->default('open')->comment('What the customer chose: keep the order open or cancel it');
    $table->timestamp('paid_at')->nullable()->comment('When the payment arrived; null while the order is unpaid');
    $table->json('metadata')->nullable()->comment('Optional provider metadata (payment intent id, etc.)');
    $table->softDeletes()->comment('Soft delete timestamp - keeps order history');
    $table->timestamps();

    $table->index(['user_id', 'paid_at', 'created_at']);
});
```

**How to write the comments:**

- Be descriptive: write `'Customer who placed the order'`, not `'ID'`.
- Explain the column's purpose, and include units (`'Duration in seconds'`).
- Say why a column is nullable, and describe the structure of JSON columns.

**Index what the scopes query.** Every column a scope filters or sorts by gets an index. Make it composite in the order the query uses it: equality filters first, then the sort column.

### Money: Integer Storage

Never store money as `decimal` or `float`. Store it as integer cents, which avoids rounding errors, and format it in a model accessor.

### Records With History

- Soft delete every model that other records depend on or that a user may want back. Delete for good only on purpose (a clean-up, a conversion).
- Never change a finished transaction (a paid order, a sent invoice). Correct it with a new record, such as a refund or a credit note.
- When an app takes money, store a snapshot of the price, in cents, on the record at the moment of purchase. A later price change must never change a past order.

### Models

```php
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'status' => OrderStatusEnum::class,
            'total_cents' => 'integer',
            'paid_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected function formattedTotal(): Attribute
    {
        return Attribute::get(fn (): string => number_format($this->total_cents / 100, 2, ',', '.').' EUR');
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->whereNotNull('paid_at');
    }
}
```

### Status and Consequences

A status column holds only what the user chose (`draft`, `published`). What happens as a result of an event gets its own column, usually a timestamp (`completed_at`, `sold_at`), so the event never overwrites the user's choice. Code asks the model, never the enum:

```php
public function isOpen(): bool
{
    return $this->completed_at === null;
}
```

### Database Seeders

Register every seeder in `DatabaseSeeder.php` in dependency order:

1. Independent and lookup tables (no foreign keys)
2. First-level dependents, which depend on group 1
3. Second-level dependents, which depend on group 2
4. Pivot tables last

Before you add a seeder, check the model's foreign keys and which seeders create the models it references, then place it after all of them. Use factories where they exist.

## Data Flow: Database → Frontend

The flow is Model → Controller → Inertia (or a view) → component. Every transformation you add without need is accidental complexity.

- **Model**: accessors, relationships, scopes, casts, money formatting
- **Controller**: thin. It authorizes, queries with scopes and passes the data on.
- **Frontend**: computed values for presentation logic
- **Services**: only business logic with side effects, never data reshaping

A thin controller authorizes, queries with scopes and passes models on:

```php
// Good: the model and its scopes shape the data
class OrderController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Orders/Index', [
            'orders' => Order::query()->paid()->with('customer')->latest()->paginate(20),
        ]);
    }
}

// Bad: the controller reshapes the data by hand
class OrderController extends Controller
{
    public function index(): Response
    {
        $orders = Order::query()->where('status', 'open')->get();

        return Inertia::render('Orders/Index', [
            'orders' => $orders->map(fn (Order $order) => [
                'id' => $order->id,
                'customer_name' => $order->customer->name,
            ]),
        ]);
    }
}
```

### Inertia Payloads

Everything a controller passes to Inertia is public: it sits in the page's HTML and in the browser's memory.

- Secrets are always in the model's `$hidden` (passwords, tokens, API keys, 2FA secrets), and so are internal file paths and provider IDs that the page doesn't need.
- A related user exposes only public fields (name, avatar), never `email`, `role` or other account data.
- Name display values `{field}_formatted` (in the active locale) and enum labels `{field}_label`. Never send one field per locale.
- Shape the payload with `$hidden`, accessors or API Resources, never with mapping in the controller.

Before you add a data transformation, go through this list:

1. Can a model accessor handle it? → put it in the model.
2. Can an Eloquent scope handle it? → put it in the model.
3. Can a computed value in the component handle it? → put it in the frontend.
4. Is it business logic with side effects across several models? → put it in a service.
5. None of the above? → you probably don't need it.

## Comments

Comments are short and about the code they sit on. Most good code needs none.

- One line, saying what the code does or why it is done this way. If it needs a paragraph, the code needs a rewrite.
- No narration: don't restate a signature, don't label the obvious, don't write about the task, the diff or the past.
- PHPDoc over inline comments, with array shapes where they earn their keep.
- Nothing left over: no banner headings, no TODOs, no commented-out code, no `@param` that only repeats the type hint.
- A stale comment is a bug. Change commented code and you update or delete the comment in the same edit.
- The same rule holds in every language: migration `->comment()`, Vue and TypeScript comments.

## Local Environment Notes

- Local development uses the database named in the project guidelines. The **tests run on SQLite in memory** (`phpunit.xml`).
- Keep queries portable. Avoid raw SQL that only one database understands, so the same code runs on both.

## Pre-Commit

```bash
vendor/bin/pint --dirty
npm run format && npm run lint        # when these scripts exist in package.json
php artisan test --compact
php artisan migrate:fresh --seed      # when migrations or seeders changed; deletes the database, see the project guidelines
```

Before you finish, check the change against every Core Rule above.

## Subagent Delegation

When these agents are installed, delegate the repetitive checks to them (Agent tool) instead of running them inline. It keeps noisy output out of the main conversation and catches more mistakes.

| Task                          | Subagent                       | When                                                                               |
| ----------------------------- | ------------------------------ | ---------------------------------------------------------------------------------- |
| The whole Pre-Commit block    | `quality-gate`                 | After every code change (say whether migrations or seeders changed)                |
| Browser and UI verification   | `browser-verifier`             | After every frontend change, on the project's local URL                            |
| Conventions review            | `laravel-conventions-reviewer` | Before committing non-trivial changes                                              |
| Security and hardening review | `security-hardening-reviewer`  | Before merges and releases; after auth, upload, download or input-handling changes |
| Performance audit             | `performance-auditor`          | After query, model or controller changes, and before releases                      |
| Maintainability review        | `maintainability-reviewer`     | Before merging non-trivial changes; after adding error paths, jobs or services     |

Act on their verdicts in the main conversation: the fixes happen there, the execution noise stays with the agent.
