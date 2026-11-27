# Modern Gas Suppliers Uganda Ltd – Website

> Safe, affordable cooking gas delivered to your door.

This is the official website of **Modern Gas Suppliers Uganda Ltd**, a supplier of LPG (cooking gas) cylinders, refills, cookers and accessories based in Fort Portal Tourism City, Uganda.
Customers can browse products, order a gas refill online, and track their order without creating an account.

The site was built as the practical project for **BIT 2103 – Internet Technologies & Advanced Website Development**.

| | |
|---|---|
| **Local address** | http://localhost/moderngas |
| **Live address** | _To be added_ |
| **Built with** | WordPress, WooCommerce, Elementor, Astra (child theme) |
| **Hosting** | XAMPP (local) · Online hosting: _to be added_ |

---

## 1. What the website does

| Feature | What it means for the user |
|---|---|
| **Order a Refill** | A simple form where a customer enters their name, phone, delivery address, cylinder type, quantity and preferred date. No login needed. Payment is cash or Mobile Money on delivery. |
| **Track Your Order** | The customer enters their order number (e.g. `MG2611-1234`) and phone number to see the status of their delivery. |
| **Online Shop** | Product catalogue (16 products) in four categories: Gas Refills, New Cylinders, Cookers & Burners, Accessories. Items with a fixed price can be added to the cart. |
| **Brands** | Shows the brands stocked: Shell Gas, Total, Stabex, Oryx, Mogas, VenGas. |
| **Blog & Notice Board** | Gas safety tips (e.g. how to detect a gas leak) and company notices. |
| **Gallery** | Photos of the team, depot, delivery motorcycles and customers. |
| **Contact** | Phone, email, WhatsApp button, address and opening hours. |

---

## 2. Pages on the site

| Page | Address (after the site URL) | Purpose |
|---|---|---|
| Home | `/` | Hero banner, services, featured products, brands, director's message, statistics, gallery, blog, notices |
| About Us | `/about-us/` | Company background and team |
| Services | `/services/` | Refills, new cylinders & starter kits, home and business supply |
| Shop | `/shop/` | All products (WooCommerce) |
| Order a Refill | `/order-refill/` | Online refill order form |
| Track Your Order | `/track-order/` | Order status lookup |
| Gallery | `/gallery/` | Photo gallery |
| Blog | `/blog/` | Safety tips and news |
| Contact Us | `/contact-us/` | Contact details |
| Privacy Policy | `/privacy-policy/` | How customer data is used |

---

## 3. Technologies used

| Part | Tool | Why it was chosen |
|---|---|---|
| Content Management System | **WordPress** | Easy to manage pages, posts and media without coding |
| E-commerce | **WooCommerce** | Product catalogue, categories, prices and cart |
| Page builder | **Elementor** | Drag-and-drop design of pages |
| Theme | **Astra** + custom child theme **`moderngas-child`** | Fast, lightweight theme; the child theme holds our own colours and styles so theme updates do not overwrite them |
| Custom order system | Custom plugin code (prefix `mgrt`) | Handles the refill order form and order tracking, and stores data in its own database tables |
| Database | **MySQL / MariaDB** | Stores all site content, products and orders |
| Local server | **XAMPP** (Apache + PHP + MySQL) | Runs the site on the developer's computer |

---

## 4. Database

WordPress uses the standard `wp_` tables (posts, pages, users, options, etc.). The custom order system adds three of its own:

| Table | Stores |
|---|---|
| `wp_mg_cylinder_types` | The cylinder options shown on the order form (6kg/12kg new cylinders, 6kg/12kg/45kg refills) and their prices |
| `wp_mg_customers` | Customers who have placed orders (name, phone, email, area, address) |
| `wp_mg_orders` | Each refill order: order number, customer, cylinder, quantity, delivery date, notes and status |

WooCommerce also adds its own tables (prefixed `wp_wc_` and `wp_actionscheduler_`).

---

## 5. Folder structure

```
moderngas/                  ← the WordPress site
├── wp-admin/               ← WordPress dashboard (do not edit)
├── wp-includes/            ← WordPress core files (do not edit)
├── wp-content/
│   ├── themes/
│   │   ├── astra/              ← parent theme
│   │   └── moderngas-child/    ← our custom styling
│   ├── plugins/
│   │   ├── woocommerce/
│   │   ├── elementor/
│   │   └── (custom order & tracking plugin)
│   └── uploads/            ← images and media
├── wp-config.php           ← database connection settings
└── index.php
```

---

## 6. Running the site locally (XAMPP)

1. **Install XAMPP** and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Copy the `moderngas` folder into `C:\xampp\htdocs\`.
3. Open **http://localhost/phpmyadmin**, create a database called `moderngas`, and **Import** the `.sql` backup file.
4. Check `wp-config.php` contains the local settings:
   ```php
   define( 'DB_NAME', 'moderngas' );
   define( 'DB_USER', 'root' );
   define( 'DB_PASSWORD', '' );
   define( 'DB_HOST', 'localhost' );
   ```
5. Open **http://localhost/moderngas** to view the site, or **http://localhost/moderngas/wp-admin** to log in.

---

## 7. Putting the site online (Hosting)

_To be completed once the site has been hosted online._

---

## 8. Managing the website (for the business)

| Task | Where in the dashboard |
|---|---|
| Add or edit a product / price | **Products → All Products** |
| Write a blog post or notice | **Posts → Add New** |
| Edit a page's design | Open the page → **Edit with Elementor** |
| Change menu links | **Appearance → Menus** |
| Upload photos | **Media → Add New** |
| View refill orders | The custom order system's menu in the dashboard |

---

## 9. Common problems

| Problem | Likely cause and fix |
|---|---|
| **Error establishing a database connection** | Wrong details in `wp-config.php` – re-check the database name, user, password and host. |
| **Pages show 404 but the home page works** | Go to **Settings → Permalinks** and click **Save Changes**. |
| **XAMPP MySQL won't start** | Another program is using port 3306 – stop it or change the port in XAMPP. |

---

## 10. Contact

**Modern Gas Suppliers Uganda Ltd**
Plot 38, Nyakaana Road, Fort Portal Tourism City, Uganda
📞 +256 773 856 424 · ✉️ modernlpgas@gmail.com
🕒 Mon – Sun: 7:00am – 9:00pm

© 2026 Modern Gas Suppliers Uganda Ltd. All rights reserved.
