

- composer vendor-expose
- include the js and css

- set in .env file
SWIFTTYPE_ENVIRONMENT=avi
or in Admin > Settings > AppSearch Settings
but the enviroment variable takes precedence because copying databases could result in index contamination when one
forgets to change that value in the SiteConfig. It's best to set this in the .env file.
