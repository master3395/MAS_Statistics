================================================================================
  GeoLite2-City Database - Download Instructions
  Canonical MaxMind City DB for CMSMS Statistics AND Infoskjerm
================================================================================

This directory holds the MaxMind GeoLite2-City database used by:

  - CMS Made Simple module: modules/Statistics (this folder)
  - Infoskjerm dashboard analytics (reads this file first, then a local fallback)

Keep GeoLite2-City.mmdb here as the shared source of truth. After replacing it,
sync Infoskjerm's fallback copy:

  cp -f /home/newstargeted.com/public_html/modules/MAS_Statistics/geoip/GeoLite2-City.mmdb \
        /home/newstargeted.com/infoskjerm.newstargeted.com/modules/geoip/GeoLite2-City.mmdb
  chown newst3922:newst3922 \
        /home/newstargeted.com/infoskjerm.newstargeted.com/modules/geoip/GeoLite2-City.mmdb

--------------------------------------------------------------------------------
DOWNLOAD INSTRUCTIONS
--------------------------------------------------------------------------------

1. Create a FREE MaxMind Account:
   https://www.maxmind.com/en/geolite2/signup

2. Login to your MaxMind account

3. Go to the Download Page:
   https://dev.maxmind.com/geoip/geolite2-free-geolocation-data

4. Download "GeoLite2-City" in "GeoIP2 Binary (.mmdb)" format

5. Extract the archive and place the file here named exactly:
   GeoLite2-City.mmdb
   Path: modules/MAS_Statistics/geoip/GeoLite2-City.mmdb

--------------------------------------------------------------------------------
VERIFICATION
--------------------------------------------------------------------------------

CMSMS Statistics:
1. CMS Admin → Extensions → Statistics → Settings
2. Look for "GeoIP database file found" (green)

Infoskjerm:
- Wrapper prefers this path, then modules/geoip/GeoLite2-City.mmdb fallback
- Check logs for: GeoIP2: Using database ...

--------------------------------------------------------------------------------
FILE PROTECTION
--------------------------------------------------------------------------------

Do not expose .mmdb files over HTTP. Keep them outside public download routes.
