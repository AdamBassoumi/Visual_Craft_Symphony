# VisualCraft

A marketplace for 3D models, templates and illustrations, made with Symfony. Makers
open a shop, and visitors search by colour: the site finds the colours of every
picture by itself.

University project, reworked since: the code and every page were redone.

![Demo: a search by blue, then by purple, then a product and its colours](docs/demo.gif)

| Home page | A product and its colours |
| --- | --- |
| ![Home page](docs/home.jpg) | ![A product, with its colours](docs/product.jpg) |

**Built with** Symfony, Doctrine and Twig.

## Try it

Needs PHP 8.2+ with the `gd`, `mbstring` and `pdo_sqlite` extensions, and Composer.
On Windows, remove the `;` before those three lines in `php.ini`.

```bash
composer install
composer demo
composer start
```

Open <http://localhost:8000>. The demo has three accounts, all with the password
`demo-demo`, and they exist only there:

| Email | What it can do |
| --- | --- |
| `demo@example.com` | review products, open a shop |
| `ines@example.com` | change its own shop, Polyhedra |
| `admin@example.com` | change everything, categories and people |

The shops, people and reviews are made up, and the pictures were drawn for this project.

## Use it with MySQL

Put `DATABASE_URL` and a long random `APP_SECRET` in `.env.local`, then:

```bash
php bin/console doctrine:schema:create
php bin/console app:make-admin you@example.com
```

The second command needs an account created on the site first. The tables have new
names, so data from the first version is not picked up.

## How it is organised

```
src/
  Controller/   one per part of the site
  Entity/       users, shops, products, categories, reviews
  Picture/      stores pictures and finds their colours
  Repository/   the product search
  Security/     who may change a shop or product
  Command/      app:demo and app:make-admin
templates/      the pages
public/css/     base.css for every page, then one file per page
demo/           pictures for the demo
```

- A shop and its products can be changed only by their owner or an administrator.
- Everything that changes data needs a hidden token, so another site cannot trigger it.
- An uploaded picture is drawn again before it is kept, so nothing else in the file survives.
- Five wrong passwords block the login for a minute.

## Tests

```bash
composer test
```

## Known limits

- There is no payment, so every download is free, and a download is the picture itself.
- There is no password reset.
