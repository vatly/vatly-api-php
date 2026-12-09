<?php

/**
 * A TCP server that reads each request and closes the connection without a
 * response, the way a dropped proxy connection looks to cURL (CURLE_GOT_NOTHING).
 * It appends one line to the file in argv[2] per connection.
 *
 * Usage: php empty-response-server.php <port> <connection log file>
 */

$server = stream_socket_server('tcp://127.0.0.1:' . $_SERVER['argv'][1]);

while ($connection = stream_socket_accept($server, -1)) {
    fread($connection, 8192);
    file_put_contents($_SERVER['argv'][2], "connection\n", FILE_APPEND);
    fclose($connection);
}
