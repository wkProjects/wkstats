# Webkicks

Facts about Webkicks that the code relies on but can't show.

## Chat names and capitalisation

A chat name has 3 to 20 characters: letters, digits, `-` and `_`, starting and ending with a letter or digit
(`ChatName` of wkAPI, which wkqb-web uses too). The CHECK constraint `chat_name` on `userData.u_chat` enforces it
in lower case.

A chat exists in one capitalisation only: there can't be a `Kaffee` and a `kaffee` on the same server. Webkicks
creates chats in lower case, so the lower-case name is the canonical one. The unique key
`chat` on `userData (u_server, u_chat)` compares names without case (collation `utf8mb4_general_ci`), so there is
one account per chat whatever the case.

Whether an address in another case works depends on the trailing slash. For the chat `kaffee`:

- `https://serverN.webkicks.de/Kaffee/` loads the chat, without a redirect to the right capitalisation
- `https://serverN.webkicks.de/Kaffee` is a 404

An unknown chat is a 404 without the slash too, and with it a redirect to `https://www.webkicks.de/`.

The lower-case name is canonical, and everything that does anything with a chat uses it. wkstats.de stores the
name in lower case whatever was entered (`Accounts::parseChat()`), counting takes it in lower case from the chat
frame's address (`Counter::parse()`), and `Webkicks::fetchUrl()` asks for the address in lower case, without the
slash.

## The live stream token is not sensitive

The chat frame's address has a live stream token after the nickname:
`https://serverN.webkicks.de/<chat>/chatstream/<nick>/<token>`. It is not a secret or a credential: opening that
address only gives a blank white page and doesn't affect the chat session in any way. So it needs no protection
when it reaches wkstats.de: as the `Referer` of `/__count.php`, as its `?referrer=` parameter, or in the logs.
