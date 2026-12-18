# Clothing Store

Mobile-first saree store built with Next.js, TypeScript and Tailwind CSS. The app reads its catalog, branding, home banners, policies and contact information from the Clothing Store PHP storefront and MySQL database. It uses the storefront customer accounts, order history and private Try-On gallery.

## Requirements

- Node.js 20 or newer
- npm

## Local setup with XAMPP

Keep this folder at `C:\xampp\htdocs\clothingstore\mobileapp` and start MySQL in XAMPP. Start the loopback PHP server from PowerShell in a separate terminal.

```powershell
& C:\xampp\php\php.exe -S 127.0.0.1:8080 -t C:\xampp\htdocs
```

In the mobile app folder, run:

```bash
npm install
npm run dev
```

Open http://localhost:3000. The app is designed for phone widths (360–430px), so use your browser's device mode on desktop.

## Deployment

Set `RK_PHP_STORE_URL` on the Next.js server to the base URL of the existing PHP store. Deploy `mobileapp/backend/` at that base URL under `mobileapp/backend/`, and deploy the updated storefront `ajax-order.php` alongside the PHP store. Both the website and app use the same database. The browser accesses the API and local store photos through the Next.js origin.

Google sign-in uses the store's existing Firebase project. Add the app hostname to that project's authorized domains. The same verified account sees its website orders and its private Try-On gallery. New Try-On generation uses the store's existing Meta configuration.

The mobile web login and signup pages also use Firebase Phone Authentication and Anonymous Authentication. Guest sessions can browse the store. Orders and private account pages require a customer login. For real SMS delivery, enable billing, allow India in the Firebase SMS region policy and use an authorized hosted domain for web reCAPTCHA. Firebase's fictional test numbers can verify the flow without sending SMS.

Run `php backend/setup-refund-details.php` on the store host from the mobile app directory to provision the refund details, preferences and bank transfer records. The app uses a key derived from the store's existing Cashfree encryption key to protect saved bank and UPI details. Profile photo uploads use the store's `uploads/avatars/` directory.

App checkout uses the storefront wallet by default and collects any remaining amount via Cash on Delivery, up to ₹15,000 due. Checkout retrieves totals and coupon validation from PHP. New orders and refunds are shared with the storefront and Admin → Orders. For eligible payments received outside Cashfree, an admin can reserve a bank refund for a customer who selected their saved bank account. The admin completes the transfer with the bank and records its reference in the order. Deploy the matching storefront order handler, order profile, confirmation mailer, and admin order, delivery slip and transaction pages with the app backend.

For WhatsApp notifications, deploy the matching storefront admin settings page and run `php backend/setup-whatsapp.php` on the PHP host. Configure the connected sender and token in **Admin → Settings → WhatsApp Notifications**. Schedule `php backend/whatsapp-worker.php` on that host every five minutes. The worker's `--check` option checks local configuration without sending messages. Customers opt into three-day wishlist reminders under Personal Information.

## Scripts

| Command | What it does |
|---|---|
| `npm run dev` | Start the dev server |
| `npm run build` | Production build |
| `npm start` | Serve the production build |
| `npm run lint` | Lint the code |
| `npm run typecheck` | Type-check with `tsc` |

## Project layout

- `src/app` — routes (App Router)
- `src/components` — UI, shared and feature components
- `src/services` — app data layer
- `backend` — PHP handlers that use the storefront database and customer session
- `src/store` — client state (cart, wishlist, coupon)
- `src/mocks` — mock catalog data
