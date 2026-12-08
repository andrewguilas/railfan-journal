# Railfan Journal

Railfan Journal is a PHP and MySQL website for recording train-watching outings, equipment sightings, and Amtrak trips.

## Requirements

- PHP with the PDO MySQL extension enabled
- MySQL
- A web browser

## Local setup

1. **Create the database.** In MySQL Workbench, create an empty database named `railfan_journal`:

   ```sql
   CREATE DATABASE railfan_journal;
   ```

   Do not run `sql/db-setup.sql` unless you intend to delete and recreate the database. It starts with `DROP DATABASE`.

2. **Set database credentials.** From the project folder, copy the example configuration in PowerShell:

   ```powershell
   Copy-Item config\database.example.php config\database.php
   ```

   Edit `config/database.php` with your local MySQL host, database name, username, and password. This local file is excluded from Git; do not commit real credentials.

3. **Create the tables.** Open `sql/table-setup.sql` in MySQL Workbench and execute it against the database. The script includes the ownership columns needed by the account system.

4. **Start the website.** In PowerShell, from the project folder, run:

   ```powershell
   php -S 127.0.0.1:8000 -t public
   ```

   Open [http://127.0.0.1:8000](http://127.0.0.1:8000) for the home page. To create an account, visit [http://127.0.0.1:8000/account/register.php](http://127.0.0.1:8000/account/register.php).

## Optional sample data

Register an account first. Then execute `sql/sample-data.sql` once against a fresh schema. Its sample personal records are assigned to the first account in the database. The script uses fixed sample IDs, so do not run it repeatedly or on tables that already contain data.
