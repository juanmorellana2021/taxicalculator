#!/usr/bin/env node

/**
 * ALTOQUE (ALTQ) Token Creation Script
 * Creates a Solana SPL token on Devnet and mints initial supply
 */

import {
  Connection,
  Keypair,
  PublicKey,
  LAMPORTS_PER_SOL,
  SystemProgram,
  Transaction,
  sendAndConfirmTransaction,
} from "@solana/web3.js";

import {
  createMint,
  getOrCreateAssociatedTokenAccount,
  mintTo,
  TOKEN_PROGRAM_ID,
} from "@solana/spl-token";

import fs from "fs";
import path from "path";
import { fileURLToPath } from "url";

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

// Configuration
const CONFIG = {
  networkUrl: "https://api.devnet.solana.com",
  tokenName: "ALTOQUE",
  tokenSymbol: "ALTQ",
  decimals: 6,
  initialSupply: 1000000, // 1 million tokens
  keypairPath: path.join(
    process.env.HOME || process.env.USERPROFILE,
    ".config/solana/id.json"
  ),
};

async function main() {
  try {
    console.log("🚀 Starting ALTOQUE (ALTQ) Token Creation...\n");

    // 1. Connect to Solana Devnet
    console.log(`📡 Connecting to Solana Devnet: ${CONFIG.networkUrl}`);
    const connection = new Connection(CONFIG.networkUrl, "confirmed");

    // 2. Load or create keypair
    let payer;
    if (fs.existsSync(CONFIG.keypairPath)) {
      console.log(`📂 Loading keypair from: ${CONFIG.keypairPath}`);
      const keypairData = JSON.parse(
        fs.readFileSync(CONFIG.keypairPath, "utf-8")
      );
      payer = Keypair.fromSecretKey(new Uint8Array(keypairData));
    } else {
      console.log("🔑 Creating new keypair...");
      payer = Keypair.generate();
      const keypairDir = path.dirname(CONFIG.keypairPath);
      if (!fs.existsSync(keypairDir)) {
        fs.mkdirSync(keypairDir, { recursive: true });
      }
      fs.writeFileSync(
        CONFIG.keypairPath,
        JSON.stringify(Array.from(payer.secretKey))
      );
      console.log(`💾 Keypair saved to: ${CONFIG.keypairPath}`);
    }

    const payerPublicKey = payer.publicKey;
    console.log(`💰 Payer Public Key: ${payerPublicKey.toBase58()}\n`);

    // 3. Check balance
    const balance = await connection.getBalance(payerPublicKey);
    console.log(`🏦 Current Balance: ${(balance / LAMPORTS_PER_SOL).toFixed(4)} SOL`);

    if (balance < LAMPORTS_PER_SOL) {
      console.warn("⚠️  Low balance! You may need to airdrop SOL.");
      console.log(`\nTo get devnet SOL, run:`);
      console.log(
        `  solana airdrop 2 ${payerPublicKey.toBase58()} --url devnet`
      );
      console.log(`\nOr use the online faucet: https://faucet.solana.com/\n`);
    }

    // 4. Create Mint (Token)
    console.log(
      `\n🪙 Creating ${CONFIG.tokenName} (${CONFIG.tokenSymbol}) token...\n`
    );

    const mint = await createMint(
      connection,
      payer,
      payerPublicKey, // mint authority
      payerPublicKey, // freeze authority
      CONFIG.decimals // 6 decimal places
    );

    console.log(`✅ Token Created!`);
    console.log(`   Mint Address: ${mint.toBase58()}`);
    console.log(`   Decimals: ${CONFIG.decimals}`);
    console.log(`   Network: Solana Devnet\n`);

    // 5. Create Associated Token Account (ATA)
    console.log(`📦 Creating token account...\n`);

    const tokenAccount = await getOrCreateAssociatedTokenAccount(
      connection,
      payer,
      mint,
      payerPublicKey
    );

    console.log(`✅ Token Account Created!`);
    console.log(`   Token Account: ${tokenAccount.address.toBase58()}\n`);

    // 6. Mint Initial Supply
    console.log(
      `🏗️  Minting ${CONFIG.initialSupply.toLocaleString()} ${CONFIG.tokenSymbol} tokens...\n`
    );

    const tokenUnits = CONFIG.initialSupply * Math.pow(10, CONFIG.decimals);
    const signature = await mintTo(
      connection,
      payer,
      mint,
      tokenAccount.address,
      payerPublicKey,
      tokenUnits
    );

    console.log(`✅ Tokens Minted!`);
    console.log(`   Amount: ${CONFIG.initialSupply.toLocaleString()} ${CONFIG.tokenSymbol}`);
    console.log(`   Transaction: ${signature}\n`);

    // 7. Save configuration
    const config = {
      network: "devnet",
      tokenName: CONFIG.tokenName,
      tokenSymbol: CONFIG.tokenSymbol,
      mintAddress: mint.toBase58(),
      tokenAccountAddress: tokenAccount.address.toBase58(),
      payerPublicKey: payerPublicKey.toBase58(),
      decimals: CONFIG.decimals,
      initialSupply: CONFIG.initialSupply,
      createdAt: new Date().toISOString(),
    };

    const configPath = path.join(__dirname, "altq-token-config.json");
    fs.writeFileSync(configPath, JSON.stringify(config, null, 2));

    console.log(`📄 Configuration saved to: ${configPath}\n`);
    console.log("=".repeat(60));
    console.log("🎉 ALTOQUE Token Setup Complete!");
    console.log("=".repeat(60));
    console.log("\n📋 Token Details:");
    console.log(`   Name:              ${config.tokenName}`);
    console.log(`   Symbol:            ${config.tokenSymbol}`);
    console.log(`   Mint Address:      ${config.mintAddress}`);
    console.log(`   Token Account:     ${config.tokenAccountAddress}`);
    console.log(`   Payer/Owner:       ${config.payerPublicKey}`);
    console.log(`   Decimals:          ${config.decimals}`);
    console.log(
      `   Initial Supply:    ${config.initialSupply.toLocaleString()} ${config.tokenSymbol}`
    );
    console.log(`   Network:           ${config.network}`);
    console.log("\n");
  } catch (error) {
    console.error("❌ Error:", error.message);
    if (error.code === "ERR_MODULE_NOT_FOUND") {
      console.log("\n📦 Dependencies missing. Install with:");
      console.log("   npm install @solana/web3.js @solana/spl-token");
    }
    process.exit(1);
  }
}

// Run
main().catch(console.error);
