# Pikselin AppSearch

This module should be used on top of silverstripe/silverstripe-search-service (https://github.com/silverstripe/silverstripe-search-service).
They have fairly detailed docs on how to use their module.

What does this module do:
- indexing - including file contents of
  - PDFs (pdf)
  - Word docs (doc and docx)
  - Excel spreadsheets (xls)
- Includes a search results page and controller used for searching the whole site.

#### How files are indexed:
- On publish by creating a file in the admin assets interface
- On upload via a DataObject (page or elemental) as long as it's owned by that DataObject

#### To remove a file from the search index:
- Uncheck the 'Show in Search' checkbox then publish the file.
- Unpublish or archive the file from the admin assets section.

#### Implications:
- Files not attached to any Dataobjects are indexed if they are published.

## Usage
- Add modules to composer, if you're not 
- Run dev/build.
- Create a 'Search Results Page'. There should really just be one of this page but this module does not come with
functionality to enforce this.
- Include the search form in the header
- include the js/css?
- Create a search.yml file. An example can be found in
```
xxx
```
- Make sure ProcessJobQueueTask cronjob has been set up:
```
*/1 * * * * /path/to/silverstripe/vendor/bin/sake dev/tasks/ProcessJobQueueTask
```
- Trigger a full site index from Admin > Search Service.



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
- Make each file type parser its own service so that it can be customised.
