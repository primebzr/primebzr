YOUR DASHBOARD - HOW TO INSTALL
================================

A) ON THIS COMPUTER (Windows, free)
  1. Install XAMPP: https://www.apachefriends.org
  2. Unzip this folder into C:\xampp\htdocs  (for example C:\xampp\htdocs\dashboard)
  3. Double-click setup.bat
  4. The install page opens. Fill it in and click Install.
  On this computer no internet license check is needed.

B) ON YOUR WEBSITE (any PHP hosting)
  1. In the hosting panel make an empty MySQL database (note name, user, password).
  2. Upload all files of this folder to your website folder (public_html).
  3. Open  https://your-website.com/install.php  and fill it in.
  Your license is linked to that one website. To move it to another website,
  ask your provider to reset the domain.

MOVE DATA FROM THIS COMPUTER TO THE WEBSITE
  1. In the dashboard open Backup and click "Download backup".
  2. Install on the website as in B. On the install page open
     "Bring my data" and pick the backup file.

NEEDS: PHP 7.2 or newer (mysqli, openssl, json, curl, gd), MySQL / MariaDB.

AUTOMATIC JOBS (reports, alerts): in the hosting panel add a cron job every
5 minutes:   php /path/to/your/site/cron.php

Keep config.php and license.json private. Do not share them.
