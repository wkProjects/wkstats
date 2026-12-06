# Webkicks

Facts about Webkicks that the code relies on but can't show.

## Chat names and capitalisation

A chat exists in one capitalisation only: there can't be a `Kaffee` and a `kaffee` on the same server. Webkicks
creates chats in lower case, so the lower-case name is the canonical one. The unique key
`chat` on `userData (u_server, u_chat)` compares names without case (collation `utf8mb4_general_ci`), so there is
one account per chat whatever the case.

Whether an address in another case works depends on the trailing slash. For the chat `kaffee`:

- `https://serverN.webkicks.de/Kaffee/` loads the chat, without a redirect to the right capitalisation
- `https://serverN.webkicks.de/Kaffee` is a 404

An unknown chat is a 404 without the slash too, and with it a redirect to `https://www.webkicks.de/`.

wkstats.de therefore keeps chat names in lower case: registration stores the name in lower case whatever was
entered (`Accounts::parseChat()`), and `Webkicks::fetchUrl()` asks for the address in lower case, without the slash.
Counting finds the account from the chat frame's address in any case (the lookup ignores case).

## The live stream token is not sensitive

The chat frame's address has a live stream token after the nickname:
`https://serverN.webkicks.de/<chat>/chatstream/<nick>/<token>`. The token can't be used to access the chat stream,
so it needs no protection when it reaches wkstats.de: as the `Referer` of `/__count.php`, as its `?referrer=`
parameter, or in the logs.
