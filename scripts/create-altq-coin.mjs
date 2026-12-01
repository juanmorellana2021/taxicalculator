import { Connection, Keypair, LAMPORTS_PER_SOL } from '@solana/web3.js';
import { createMint, getOrCreateAssociatedTokenAccount, mintTo } from '@solana/spl-token';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';

const RPC_URL = 'https://api.devnet.solana.com';
const DECIMALS = 9;
const SUPPLY = 1_000_000n;
const MIN_SOL = 0.05;

const keyDir = path.join(os.homedir(), 'solana');
const keypairPath = process.env.ALTQ_OWNER_KEYPAIR ?? path.join(keyDir, 'altq-owner.json');
const outputPath = path.join(keyDir, 'altq-coin-devnet.json');

if (fs.existsSync(outputPath)) {
  console.error(`Coin already created. See ${outputPath}. Delete that file only if you really want a new mint.`);
  process.exit(1);
}

let owner;
if (fs.existsSync(keypairPath)) {
  owner = Keypair.fromSecretKey(Uint8Array.from(JSON.parse(fs.readFileSync(keypairPath, 'utf8'))));
  console.log('Loaded owner keypair.');
} else {
  owner = Keypair.generate();
  fs.mkdirSync(path.dirname(keypairPath), { recursive: true });
  fs.writeFileSync(keypairPath, JSON.stringify(Array.from(owner.secretKey)));
  console.log('Created new owner keypair.');
}

const connection = new Connection(RPC_URL, 'confirmed');

const balance = await connection.getBalance(owner.publicKey);
if (balance / LAMPORTS_PER_SOL < MIN_SOL) {
  console.error(`Owner ${owner.publicKey.toBase58()} needs at least ${MIN_SOL} devnet SOL. Fund it at https://faucet.solana.com and run again.`);
  process.exit(1);
}

console.log('Creating mint...');
const mint = await createMint(connection, owner, owner.publicKey, null, DECIMALS);

console.log('Creating token account and minting supply...');
const tokenAccount = await getOrCreateAssociatedTokenAccount(connection, owner, mint, owner.publicKey);
await mintTo(connection, owner, mint, tokenAccount.address, owner, SUPPLY * 10n ** BigInt(DECIMALS));

const result = {
  name: 'ALTOQUE',
  symbol: 'ATQ',
  network: 'devnet',
  mintAddress: mint.toBase58(),
  tokenAccount: tokenAccount.address.toBase58(),
  ownerPublicKey: owner.publicKey.toBase58(),
  decimals: DECIMALS,
  totalSupply: Number(SUPPLY),
  createdAt: new Date().toISOString(),
};

fs.writeFileSync(outputPath, JSON.stringify(result, null, 2));
console.log(JSON.stringify(result, null, 2));
console.log(`Saved to ${outputPath}`);
