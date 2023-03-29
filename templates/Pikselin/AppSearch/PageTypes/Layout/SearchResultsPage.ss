<div class="container one-col centred">
    <div class="content search-results" id="content">
        <h1>$Title</h1>
        $SearchForm
        <div class="results">
            <div class="block">
                <h2 class="visuallyhidden">Results</h2>
                <% if $Results %>
                    <div class="results-summary">Showing $Info.ShowingFrom-$Info.ShowingTo of $Info.Total for "<span class="term">$Search</span>"
                    </div>
                    <ul class="no-bullets">
                        <% loop $Results %>
                            <li class="search-result-block">
                                <h3 class="title">
                                    <a href="$Link" class="results-link"<% if $isFile %> target="_blank"<% end_if %>>
                                        $Title.RAW
                                    </a>
                                </h3>
                                <div class="teaser">$Body.RAW</div>
                                <span class="meta">
                                  <% if $isFile %>
                                      <a href="$Link" class="results-link" target="_blank">
                                        <span class="dl">Download</span>
                                        <span class="size">$Top.TidyFileExtension($Object.Extension) ($Top.TidyFileSize($Object.Size))</span>
                                      </a>
                                  <% end_if %>
                                </span>
                            </li>
                        <% end_loop %>
                    </ul>
                <% else %>
                    <div>
                        <% if $NoResultsContent %>
                            $NoResultsContent
                        <% else %>
                            <p>No results for that search.</p>
                        <% end_if %>
                    </div>
                <% end_if %>
            </div>
            <% with $Results %><% include Pikselin\AppSearch\PageTypes\Includes\Pagination %><% end_with %>
        </div>
    </div>
</div>
