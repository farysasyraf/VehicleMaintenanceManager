# Garage Log — vehicle maintenance manager

Laravel 13 + MySQL app with a clean, calm design: light by default, with a dark mode, large readable text and a bottom tab bar on phones. There is no front-end build step. Styles are in `public/css/garage.css`, and colours are set as CSS variables at the top of that file. Scripts are in `public/js/garage.js`.

## Run it (Laragon)

- URL: http://vehiclemaintenancemanager.test (or `php artisan serve`)
- Database: `vehicle_maintenance` (MySQL, root, no password). See `.env`.
- Demo data (2 cars + 1 motorcycle): `php artisan db:seed --class=DemoSeeder`. Log in as `demo@garage.test` / `password`.
- Start fresh with only the preset job types: `php artisan migrate:fresh --seed`
- Tests: `php artisan test`

## Features

- **Cars, motorcycles and scooters**: pick the vehicle type when you add it.
  - **Job list**: each type gets its own job types. Bikes get chain clean & lube, chain slack, chain & sprocket kit, clutch adjustment, fork oil, valve clearance and front/rear tyres. Scooters get gear oil, CVT service and CVT drive belt.
  - **Intervals**: shared items use bike intervals on two-wheelers, e.g. engine oil every 3,000 km / 4 months instead of 5,000 km / 6 months.
  - **Warning windows**: these scale with the interval (~15% of the distance, ~20% of the time). A 500 km chain lube warns at 100 km and doesn't sit on "due soon" all the time.
  - **Forms**: the service form only shows jobs that fit the selected vehicle.

- **Vehicles**: make, model, year, plate, VIN, colour, fuel, photo and odometer. You can have several vehicles and archive the ones you've sold.
- **Service log**: one job card can cover several items (oil + filter). Each card has cost, workshop, parts, notes and receipts (images or PDF). It shows on a timeline for each vehicle, and you can search, filter and export it to CSV.
- **Schedules**: set an interval in km, in months, or both, and the item is due at whichever comes first. You can change the warning thresholds for each item. Presets cover engine oil, filters, plugs, coolant, brake fluid, tyres and more, and you can add custom job types under *Job types*.
- **Mileage prediction**: average km/day comes from your odometer history. It is used to estimate when a km limit will be reached, and an item is marked "due soon" when that estimate falls inside the warning window.
- **Odometer**: quick update from the dashboard. Every reading is kept, and the odometer never goes backwards.
- **Dashboard and alerts**: a job board of overdue and due-soon items across all vehicles, plus the last and next service for each vehicle.
- **Fuel log**: km/L and L/100 km, measured between full-tank fills, and fuel cost per km.
- **Documents**: road tax, insurance, licence, inspection and warranty, with expiry reminders and one-click renewal.
- **Expenses**: totals by vehicle, category, month and year, plus running cost per km.
- **Report**: printable service history for each vehicle (Print → Save as PDF).
- **Email digest**: `php artisan garage:remind` (use `--dry` to preview). It is scheduled daily at 08:00, so `php artisan schedule:work` or a Windows Task Scheduler entry running `php artisan schedule:run` must be running. Set the `MAIL_*` values in `.env`. The default `log` mailer only writes the email to `storage/logs`.

Currency prefix: `GARAGE_CURRENCY=RM` in `.env`.

## Phone app (Android, works offline)

The same app is packaged as an Android APK with [NativePHP Mobile](https://nativephp.com/docs/mobile). Laravel and PHP run inside the app on the phone, and data is stored in a SQLite database on the phone. It needs no internet and no PC, and it is **separate** from the PC data.

**One-time setup on this PC (already done):** JDK 17, 7-Zip and the Android SDK (`%LOCALAPPDATA%\Android\Sdk`), with `JAVA_HOME` and `ANDROID_HOME` set as user environment variables.

**Build a new APK after changing the app:**

```sh
php artisan native:release patch   # bump the version (also bump NATIVEPHP_APP_VERSION_CODE in .env so it installs over the old app)
php artisan native:package android --build-type=release
```

The APK is written to `nativephp/android/app/build/outputs/apk/release/app-release.apk`.

**Notes**

- **Signing key:** the APK is signed with `credentials/android/garage-log.jks`. Its passwords are the `ANDROID_*` keys in `.env`. **Back up both.** Updates must be signed with the same key, or Android will refuse to install them over the existing app.
- **File uploads:** NativePHP's WebView has no file picker by default. `php artisan app:patch-android` adds one, for vehicle photos, receipts and documents. Re-run it after `php artisan native:install --force`, which regenerates `nativephp/`.
- **Presets:** the phone runs migrations on start but not seeders. The built-in service types are therefore inserted by the migration `2026_12_08_000100_seed_preset_service_types`.
- **Not in the APK:** files uploaded on the PC (`storage/app/public/*`), the signing key and tests are excluded from the bundle. See `cleanup_exclude_files` in `config/nativephp.php`.
- **Phone notifications** (Settings → Notifications): reminders are scheduled on the phone itself, so they arrive with the app closed, offline, and after a restart. They are rebuilt after any change and every few hours while the app is in use (`app/Support/Notifications/PhoneReminders.php`, `SyncPhoneReminders` middleware). This uses the community plugin `ikromjon/nativephp-mobile-local-notifications`, **pinned to 1.12.0** after a code review: it makes no network requests unless given an image link, which this app never sends. Review the code again before upgrading.
- **Email reminders** don't run on the phone; use phone notifications instead.
- **Timezone:** `APP_TIMEZONE` defaults to `Asia/Kuala_Lumpur`, so "today" and notification times are local.

## Where the core logic lives

- `app/Models/MaintenanceSchedule.php`: `status()` decides OK / due soon / overdue ("whichever comes first" plus the prediction).
- `app/Support/ScheduleStatus.php`: the result object (km left, days left, effective due date, trigger).
- `app/Support/Alerts.php`: collects the alerts used by the dashboard, the alerts page and the email.
- `app/Models/FuelLog.php`: `economy()` calculates fuel use between full tanks.
