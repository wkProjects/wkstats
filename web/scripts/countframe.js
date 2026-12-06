(function(){
    // Only up to the nickname (https://serverN.webkicks.de/chat/chatstream/Nick/): what follows, like the stream
    // token, is the chatter's access to the chat and must not leave it
    var login = /^https?:\/\/server\d+\.webkicks\.de\/[^\/?#]+\/[a-z_]+\/[^\/?#]+\//.exec(document.referrer);
    if(!login){
        return;
    }
    var s = document.createElement('script');
    s.type = 'text/javascript';
    s.async = true;
    s.referrerPolicy = 'origin';
    s.src = 'https://wkstats.de/__count.php?referrer=' + btoa(login[0]);
    var x = document.getElementsByTagName('script')[0];
    x.parentNode.insertBefore(s, x);
})();
