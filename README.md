# Pikselin AppSearch

This module should be used on top of silverstripe/silverstripe-search-service (https://github.com/silverstripe/silverstripe-search-service).
They have fairly detailed docs on how to use their module.

What this module does:
- Indexes file contents of
  - PDFs (pdf)
  - Word docs (doc and docx)
  - Excel spreadsheets (xls)
- Includes a search results page and controller used for searching the whole site. It's called 'Search Results' page
so as not to conflict with any existing 'Search' page and allows for an easier transition, if this is required. 
  - Has content-loadable elements like the results per page or the "no results" copy. 
- Task to update existing ShowInSearch values for Files.
- Add an AppSearchID field and a separate CMS Search tab - including the Files data object.
- AppSearch querier service, which can return a paginated list (as used in the search controller) or raw AppSearch
results

#### How files are indexed:
It's basically indexed on publish of the File DataObject. This includes:
- On publish by creating a file in the admin assets interface
- On upload via a DataObject (page or elemental) - when the DataObject is published, 
assuming the DataObject owns the File

#### To remove a file from the search index:
- Uncheck the 'Show in Search' checkbox then publish the file or
- Unpublish or archive the file from the admin assets section.

#### Implications:
- Files not attached to any DataObjects are indexed if they are published.

## Usage
- If you're not using composer to install this module, make sure to update your composer.json (using this module's 
composer.json as a basis):
  - required directive
  - expose directive
  - autoload directive
- Run composer update and vendor-expose
```
> composer update
> composer vendor-expose
```
- Create an Elastic Cloud account and create a deployment. Credentials can be found here:
```
https://<endpoint/host:port>/app/enterprise_search/app_search/credentials
```
No need to create the engine as this will automatically be created based on the IndexConfiguration 'indexes' directive
set about in the yml file. 
- Add the APP_SEARCH_ENDPOINT and APP_SEARCH_API_KEY to your .env file and all the other environment's .env file. 
Example:
```
APP_SEARCH_ENDPOINT="https://my-deployment-64ffda.ent.us-east-2.aws.elastic-cloud.com"
# Elastic AppSearch Private API Key
APP_SEARCH_API_KEY="private-ek6ac3uppjwoau96upcd3xc9"
```    
- Run dev/build.
- Create a 'Search Results Page'. There should really just be one of this page but this module does not come with
functionality to enforce this.
- Include the search form in the header.
- Add/tweak any HTML, CSS or JS.
- Create a search.yml file. An example can be found here:
```
_config/search.yml
```
- Check appsearch.yml and override the config as necessary.
- All images and files's ShowInSearch default value is set to true, so you may want to run some tasks to update these 
values before triggering a reindex of the site. More information about pertinent tasks are in the [Tasks section]
  (#tasks).
- Make sure ProcessJobQueueTask cronjob has been set up:
```
*/1 * * * * /path/to/silverstripe/vendor/bin/sake dev/tasks/ProcessJobQueueTask
```
- Trigger a full site index from Admin > Search Service.

### Platform.sh
There are a few extra steps to do to make this work in a Platform.sh host.
- Patform.sh doesn't respect 'only' directives in SilverStripe yml config files so the enterprisesearch.yml file in `vendor/silverstripe/silverstripe-search-service/_config/enterprisesearch.yml` should be copied in the site's config with the 'only' directives removed and the config name changed.
- Update `app/_platformsh.php` to make extra env variables work
```
    // Used in index naming variations
    if(isset($variables['SS_ENVIRONMENT_TYPE'])) {
        Environment::setEnv('SS_ENVIRONMENT_TYPE', $variables['SS_ENVIRONMENT_TYPE']);
    }

    // Allow for Elastic search environment vars
    if(isset($variables['ENTERPRISE_SEARCH_API_KEY'])) {
        Environment::setEnv('ENTERPRISE_SEARCH_API_KEY', $variables['ENTERPRISE_SEARCH_API_KEY']);
    }
    if(isset($variables['ENTERPRISE_SEARCH_ENDPOINT'])) {
        Environment::setEnv('ENTERPRISE_SEARCH_ENDPOINT', $variables['ENTERPRISE_SEARCH_ENDPOINT']);
    }
```
- Make sure these variables are set on every Platform.sh environment.

Examples of all these can be seen in the Muka Tangata site.

## Tasks
The UpdateShowInSearchTask updates the ShowInSearch value of all existing records in the File class. 
All files, images and folders have ShowInSearch ticked by default.
More docs in the actual file. 
This can be used as a base to create further tasks for other pagetypes or objects.

## Caveats
- AppSearchID stored in SilverStripe is not really the id returned after being indexed as it's processed by queuedjobs.
It's the ID that was generated as the AppSearch ID. This means that there is a remote possibility that it could be 
wrong.
- The function where the AppSearchID is updated isn't called when a page should be removed from index. 
As a result, the AppSearchID field can have a value even if it has been removed from the index though this has been 
mitigated by the onBeforePublish() in AppSearchDataObjectExtension class.
- AppSearchQuerier assumes there is only one index/engine (per environment). If there are more indices, the code 
will have to be updated.

## To do
- Add some default JS and CSS so this can be used out of the box with just minor tweaks.
- Make each file type parser its own service so that each file type parser can be customised.
- Issues with AppSearchID (outlined here: src/Extensions/DataObjectDocumentExtension.php)
- Better error indicators when using AppSearch.
