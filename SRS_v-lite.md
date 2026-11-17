# LUMÉ Beauty Studio — SRS (Lite)

Version 1.0 · 2026-11-16 · Short companion to `SRS.md`

## What it is

A web app for advance salon reservations. Customers book a time, pay a 20% deposit through PayMongo, and the salon sees the schedule. No walk-ins.

## Users

| Role | Does |
|---|---|
| Guest | Views landing page, registers, logs in |
| Customer | Verifies email, books, pays deposit, views and cancels own bookings |
| Stylist | Sees own appointments, starts and completes own services |
| Receptionist / Manager / Owner | Sees all appointments, changes statuses, views clients, staff, services |

Customers can only ever see their own records.

## Customer flow

1. Register with name, email, mobile, password.
2. Enter the 6-digit code sent by email (valid 5 minutes).
3. Pick a service.
4. Pick a date from a month calendar (month buttons switch months) and a time from a grid grouped into morning, afternoon, and evening. Unavailable dates and times are grayed out and cannot be chosen. Choosing a date updates the time list in place, without reloading the page.
5. System finds stylists free for the whole service and assigns the first one.
6. Reservation is held for 15 minutes while the deposit is unpaid.
7. Pay 20% deposit on PayMongo. Webhook confirms the payment, booking becomes Confirmed.
8. Visit the salon; staff mark the service In Progress, then Completed.
9. Cancel before the appointment date if plans change. Paid bookings become Refund Pending.

## Rules

- Advance reservations only. One service per booking.
- Deposit is always 20%. Balance is paid in studio.
- Unpaid holds expire after 15 minutes and release the slot.
- Paid bookings never expire automatically.
- Late payment on a released slot is flagged for manual refund, not auto-refunded.
- Studio time is Asia/Manila. Currency is PHP.
- Customers pick time, not stylist.
- The whole service must fit inside the stylist's shift.
- Past confirmed or in-progress bookings auto-complete.
- Every important action is audited; audit failure never undoes the action.

## Security

- Passwords and OTP codes stored hashed.
- OTP limits: 5 attempts, 60-second resend cooldown, 5 requests per account and 20 per IP per 25 minutes.
- Booking and payment blocked until email is verified.
- CSRF on all web forms; webhook authenticated by PayMongo signature.
- Payment amount and currency checked against server-calculated values.
- Duplicate webhooks ignored.
- Roles and ownership checked on the server.

## Built now

Accounts and login, email verification, service list, calendar date picker, grouped time grid, stylist auto-assignment, 15-minute holds, PayMongo checkout, verified webhook confirmation, cancellation with refund flag, expiry, auto-completion, staff dashboard, appointment search and filters, status updates, read-only client/staff/service lists, audit log.

## Not built

Walk-ins, queue, check-in, multiple services per visit, rescheduling, customer-chosen stylist, no-show status, automatic refunds, reminder or confirmation emails, staff/schedule/service editing screens, reports and exports, separate permissions for manager vs receptionist vs owner, multiple branches.

## Open decisions

- 17-minute hold (15 + 2 grace) or keep 15.
- No-show policy.
- Refund procedure and who performs it.
- Permission matrix per role.

## Before production

- SMTP configured locally; real OTP delivery verified. Keep the App Password out of git.
- Complete a live PayMongo payment and webhook.
- Test backup and restore of `salon_db`.
- Check the main flows on a small phone.

## Stack

PHP 8.2, CodeIgniter 4.7.4, MySQL. Tests: `php vendor\bin\phpunit --no-coverage`.
