# ltw04g06

- Afonso Cabral (up202405418)
- Henrique Pereira (up202404170)
- Pedro Monteiro (up202405590)

## Features

**All users:**
- [x] Register a new account.
- [x] Log in and out.
- [x] Edit their profile, including name, username, password, and profile photo.

**Members:**
- [x] Browse the schedule of available fitness classes, filtering by type, trainer, day, or time.
- [x] Enroll in and cancel enrollment from upcoming classes, subject to capacity limits.
- [x] View trainer profiles, including their specializations and the classes they teach.
- [x] Check the current availability of equipment in the main training area.
- [x] Leave ratings and reviews for classes they have attended.

**Trainers:**
- [x] Manage their public profile, including bio, specializations, and certifications.
- [x] View the roster of members enrolled in their classes.
- [x] Track and manage their assigned class schedule.

**Admins:**
- [x] Manage members and trainers (create, update, and deactivate accounts).
- [x] Manage the class catalog (create, edit, and remove classes) and assign trainers to them.
- [x] Manage equipment in the main training area (add, update availability status, and remove items).
- [x] Elevate a user to admin status.
- [x] Oversee and ensure the smooth operation of the entire system.

**Extra:**
- [x] Graceful Degradation - All forms work via standard HTML POST submissions with server-side redirects. When JavaScript is enabled, forms are intercepted and submitted via AJAX for a seamless no-reload experience. If JavaScript is disabled, the application falls back to full-page reloads.
- [x] Personal Training Booking - Members can browse trainer availability slots and book one-on-one personal training sessions. Trainers manage their availability and can confirm, cancel, or complete bookings from their dashboard.
- [x] Membership Plans - Tiered membership plans (Normal and Premium) with different access levels and monthly class limits. Members can view, compare, and subscribe to plans.
- [x] Class Waitlist - When a class session is full, members can join a waitlist and are automatically enrolled when a spot opens up.
- [x] Physical Stats - Each member can track their weight, height, and body fat percentage from their profile page.
- [x] Contact Page - A public contact form that sends messages directly to the admin dashboard.

## Running

    sqlite3 database/flowgym.db < database/schema.sql
    sqlite3 database/flowgym.db < database/seed.sql
    php -S localhost:9000

## Credentials

- carlos.admin/password123 (admin)
- monteiro/password123 (admin)
- ana.silva/password123 (trainer)
- joao.mota/password123 (trainer)
- rita.costa/password123 (trainer)
- miguel.f/password123 (member)
- sofia.m/password123 (member)
- tiago.l/password123 (member)

