(function(){
    if(parent.secondTryCounted != 1){
        // Only up to the nickname (https://serverN.webkicks.de/chat/chatstream/Nick/): what follows, like the stream
        // token, is the chatter's access to the chat and must not leave it
        var login = /^https?:\/\/server\d+\.webkicks\.de\/[^\/?#]+\/[a-z_]+\/[^\/?#]+\//.exec(window.location.href);
        if(login){
            var s = document.createElement('script');
            s.type = 'text/javascript';
            s.async = true;
            // Only the chat server as referrer (https://serverN.webkicks.de/), which tells __count.php to use ?referrer=
            s.referrerPolicy = 'origin';
            s.src = 'https://wkstats.de/__count.php?referrer=' + btoa(login[0]);
            var x = document.getElementsByTagName('script')[0];
            x.parentNode.insertBefore(s, x);
        }
        parent.secondTryCounted = 1;
    }
})();
