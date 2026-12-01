# ALTOQUE Token Creation Guide

## Quick Start - Create Token Online (Easiest)

### Option 1: Using Phantom Wallet (Recommended)
1. Install [Phantom Wallet](https://phantom.app) browser extension
2. Create or import a wallet
3. Switch network to **Devnet** (click network dropdown)
4. Go to [Solana Token Creator](https://spl-token-creator.com)
5. Connect your Phantom wallet
6. Fill in:
   - **Token Name:** ALTOQUE
   - **Token Symbol:** ALTQ
   - **Decimals:** 6
   - **Initial Supply:** 1,000,000
7. Click "Create Token"
8. Approve transaction in Phantom
9. **Save the Mint Address** (shown after confirmation)

### Option 2: Using Metaplex Token Metadata
1. Go to [Sugar CLI Generator](https://docs.metaplex.com/developer-tools/sugar/overview)
2. Or use [Solana Explorer](https://explorer.solana.com) to view token after creation

---

## For Developers - Command Line Setup

### Prerequisites
```bash
# Install Solana CLI (if not already installed)
# On Mac/Linux:
sh -c "$(curl -sSfL https://release.solana.com/v1.18.22/install)"

# On Windows: Download from
# https://github.com/solana-labs/solana/releases/download/v1.18.22/solana-release-x86_64-pc-windows-msvc.zip

# Add to PATH and verify
solana --version
```

### Create Keypair
```bash
# Generate a new keypair for token authority
solana-keygen new --force

# Or create in custom location
solana-keygen new --outfile ~/altoque-token-authority.json
```

### Create Token
```bash
# Set to Devnet
solana config set --url devnet

# Get some test SOL
solana airdrop 2

# Create the token
spl-token create-token

# Output: MINT_ADDRESS (save this!)
```

### Create Token Account
```bash
# Create account to hold tokens
spl-token create-account <MINT_ADDRESS>

# Output: TOKEN_ACCOUNT_ADDRESS (save this!)
```

### Mint Tokens
```bash
# Mint 1 million tokens (with 6 decimals)
spl-token mint <MINT_ADDRESS> 1000000

# Verify balance
spl-token balance <TOKEN_ACCOUNT_ADDRESS>
```

---

## Expected Output

After successful creation, you should have:

```
✅ Token Details:
   Name:              ALTOQUE
   Symbol:            ALTQ
   Mint Address:      AxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxQ
   Token Account:     ByyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyQ
   Decimals:          6
   Initial Supply:    1,000,000 ALTQ
   Network:           Solana Devnet
```

**Save these values** - you'll need them for:
- Database configuration
- Laravel .env file
- Smart contract deployment
- Wallet integration

---

## Next Steps

Once you have the Mint Address and Token Account:

1. **Update `.env`:**
   ```
   SOLANA_NETWORK=devnet
   SOLANA_MINT_ADDRESS=<your_mint_address>
   SOLANA_TOKEN_ACCOUNT=<your_token_account>
   SOLANA_TOKEN_DECIMALS=6
   ```

2. **Update Laravel Database:**
   ```sql
   INSERT INTO blockchain_config (key, value) VALUES
   ('solana_network', 'devnet'),
   ('solana_mint_address', '<mint_address>'),
   ('solana_token_account', '<token_account>');
   ```

3. **Test Token Transfer:**
   ```bash
   spl-token transfer <TOKEN_ACCOUNT> 100 <RECIPIENT_ADDRESS>
   ```

---

## Testnet Faucets

Need more devnet SOL?
- **Solana Faucet:** https://faucet.solana.com
- **QuickNode:** https://faucet.quicknode.com

---

## Resources

- [Solana Official Docs](https://solana.com/docs/intro/orientation)
- [SPL Token CLI Quickstart](https://solana.com/docs/tokens/quickstart)
- [Metaplex Documentation](https://docs.metaplex.com)
- [Solana Explorer](https://explorer.solana.com) (Devnet)

---

**Status:** Ready to create token 🚀
