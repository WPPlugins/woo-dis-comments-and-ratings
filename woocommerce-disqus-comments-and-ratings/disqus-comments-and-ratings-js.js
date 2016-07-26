jQuery(document).ready(function() {
    var count_them = 0;
    jQuery('.form-table input').each(function()
        {
            if( jQuery(this).val().length === 0 ) {
                jQuery(this).parents('td').addClass('notice notice-error');
             count_them += 1;
            }
        }
    );
    if (count_them < 1 ){
        if (dcar_array.active_status === "active"){
            jQuery(".submit").append('<input name="deactivate" class="button-secondary dcar-deactivate" type="button" value="Deactivate API Key">');
        }
        if(dcar_array.active_status === "inactive") {
            jQuery(".submit").append('<input name="activate" class="button-secondary dcar-activate" type="button" value="Activate API Key">');
        }
        jQuery(".submit").append('<input name="debug" class="button-secondary dcar-debug" type="button" value="Debug Message">');
     }
    
    jQuery('.dcar-activate').click(function(){
        window.location.href = window.location.href + "&dcarApiFunction=activate";
    }
    );
    jQuery('.dcar-deactivate').click(function(){
       window.location.href = window.location.href + "&dcarApiFunction=deactivate";
        }
    );
    jQuery('.dcar-debug').click(function(){
        window.location.href = window.location.href + "&dcarApiFunction=debug";
    }
    );
});
