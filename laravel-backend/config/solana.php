<?php

return [
    'network' => env('SOLANA_NETWORK', 'devnet'),
    'rpc_url' => env('SOLANA_RPC_URL', 'https://api.devnet.solana.com'),
    'websocket_url' => env('SOLANA_WEBSOCKET_URL', 'wss://api.devnet.solana.com/'),
    'mint_address' => env('SOLANA_MINT_ADDRESS'),
    'token_account' => env('SOLANA_TOKEN_ACCOUNT'),
    'token_decimals' => env('SOLANA_TOKEN_DECIMALS', 9),
    'token_symbol' => env('SOLANA_TOKEN_SYMBOL', 'ATQ'),
];
