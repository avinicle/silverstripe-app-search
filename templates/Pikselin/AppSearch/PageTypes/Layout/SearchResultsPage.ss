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
                                    <a href="$Link" class="results-link"<% if $File %> target="_blank"<% end_if %>>
                                        $Title.RAW
                                    </a>
                                </h3>
                                <div class="teaser">$Body.RAW</div>
                                <span class="meta">
                                  <% if $File %>
                                      <a href="$Link" class="results-link"<% if $File %> target="_blank"<% end_if %>><span class="dl">Download</span>
                                  <span class="size">$Top.TidyFileExtension($File.Extension) ($Top.TidyFileSize($File.Size))</span></a>
                                  <% end_if %>
                                </span>
                            </li>
                        <% end_loop %>
                    </ul>
                <% else %>
                    <div>No results for that search.</div>
                <% end_if %>
            </div>
            <% with $Results %><% include Pikselin\AppSearch\PageTypes\Includes\Pagination %><% end_with %>
        </div>
    </div>
</div>
