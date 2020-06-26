var disqus_shortname = woo_disqus_count_config_settings.shortname;
(function () {
    var dsq = document.createElement('script');
    dsq.type = 'text/javascript';
    dsq.async = true;
    dsq.src = 'https://' + disqus_shortname + '.disqus.com/count.js';
    (document.getElementsByTagName('head')[0] || document.getElementsByTagName('body')[0]).appendChild(dsq);
})();
jQuery(document).ready(function ($) {
    if (woo_disqus_count_config_settings.is_woo_list_page == false && woo_disqus_count_config_settings.comment_placement != false && woo_disqus_count_config_settings.html != '') {
        if (woo_disqus_count_config_settings.is_replace == false) {
            $(woo_disqus_count_config_settings.comment_placement).after(woo_disqus_count_config_settings.html);
        } else {
            $(woo_disqus_count_config_settings.comment_placement).html(woo_disqus_count_config_settings.html);
        }
    } else if (woo_disqus_count_config_settings.is_woo_list_page == true && woo_disqus_count_config_settings.list_placement_data != '') {
        woo_disqus_count_config_settings.list_placement_data.forEach(function (data) {
            if (data.is_replace == false) {
                $(data.comment_placement).after(data.html);
            } else {
                $(data.comment_placement).html(data.html);
            }
        })
    }
});