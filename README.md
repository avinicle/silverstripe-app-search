

- composer vendor-expose
- include the js and css

- set in .env file
SWIFTTYPE_ENVIRONMENT=avi
or in Admin > Settings > AppSearch Settings
but the enviroment variable takes precedence because copying databases could result in index contamination when one
forgets to change that value in the SiteConfig. It's best to set this in the .env file.

## Caveats:
- AppSearchID stored in Silversrtripe is not really the id returned after being indexed as it's processed by queuedjobs.
It's the ID that was generated as the AppSearch ID. This means that there is a remote possibility that it could be 
wrong. 

## To do:
- Make each file type parser it's own service so that it can be customised.
