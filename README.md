# PawRank

A website for a made-up dog show, built with PHP and MySQL for a second-year university module. It ranks the dogs by average score and lets you search every dog in the show.

Live site: https://pawrank.amrr.dev

## What it does

- Shows the top ten dogs by average score. A dog has to enter more than one competition to be ranked.
- Lets you search by name or breed, with filters and sorting. Results update as you type, and the search still works without JavaScript.
- Has a contact page for each owner.
- Has accounts for owners, judges and admins. Owners can add their dogs, judges can score the competitions they judge, and admins can change what each account can do.

## How it's built

It uses PHP, MySQL, JavaScript and CSS, with no frameworks. User input goes into the database through prepared statements, passwords are hashed, and forms are protected against cross-site request forgery.

## Running it yourself

You need PHP 8.1 or later, and MySQL or MariaDB. XAMPP includes both.

1. Create a database called `pawrank` and import `database/cis2360_dog_show_5.sql`.
2. If you don't use XAMPP's default database login, copy `config.example.php` to `config.php` and change the details.
3. Run `php -S localhost:8000 router.php` and open http://localhost:8000.

The accounts table is created the first time the site needs it.

## About the data

The dog show data was supplied for the coursework. The people and contact details in it are made up.
