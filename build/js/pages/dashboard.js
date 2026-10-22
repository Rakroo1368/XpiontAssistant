document.addEventListener('DOMContentLoaded', function () {

    const branchSelect = document.getElementById('branch_id');

    if (branchSelect) {

        makeSearchableSelect(branchSelect, {

            placeholder: 'همه شعب',

            searchPlaceholder: 'جستجوی فروشگاه...',

            noResultsText: 'فروشگاهی با این نام پیدا نشد.',

            minChars: 0,

            maxResults: 100,

            searchable: true,

            multiWordSearch: true,

            caseInsensitive: true,

            normalizePersian: true,

            clearable: true,

            closeOnSelect: true,

            openOnFocus: true,

            keyboardNavigation: true

        });

    }

});