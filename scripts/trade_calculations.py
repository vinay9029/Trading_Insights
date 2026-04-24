"""
Standalone Trading Journal calculation helper.
This file is independent of the PHP web application.
Use it to test or implement your own formulas without changing the PHP app.
"""

import json
from typing import List, Dict, Any


USD_TO_INR = 90  # approx rate

def calculate_profit(entry_price, exit_price, lot_size, trade_type):
    trade_type = trade_type.upper()

    pip_multiplier = 10000
    pip_value_per_lot = 10

    if trade_type == "BUY":
        pips = (exit_price - entry_price) * pip_multiplier
    elif trade_type == "SELL":
        pips = (entry_price - exit_price) * pip_multiplier
    else:
        raise ValueError("Invalid trade type")

    profit_usd = pips * lot_size * pip_value_per_lot

    # convert to INR
    profit_inr = profit_usd * USD_TO_INR

    return round(profit_inr, 2)

def calculate_profit_or_use_existing(trade: Dict[str, Any]) -> float:
    if "profit" in trade:
        return float(trade["profit"])

    return calculate_profit(
    float(trade.get("entry_price", 0)),
    float(trade.get("exit_price", 0)),
    float(trade.get("lot_size", 0)),
    trade.get("trade_type", "BUY")
)


def calculate_summary(trades: List[Dict[str, Any]], fee_per_trade: float = 0) -> Dict[str, Any]:
    total_trades = len(trades)
    total_profit = round(sum(calculate_profit_or_use_existing(t) for t in trades), 2)
    wins = sum(1 for t in trades if calculate_profit_or_use_existing(t) > 0)
    win_rate = round((wins / total_trades) * 100, 2) if total_trades else 0.0
    net_pnl = round(total_profit - total_trades * fee_per_trade, 2)

    return {
        "total_trades": total_trades,
        "total_profit": total_profit,
        "win_rate": win_rate,
        "net_pnl": net_pnl,
    }


def calculate_single_trade(data: Dict[str, Any]) -> Dict[str, Any]:
    entry_price = float(data.get("entry_price", 0))
    exit_price = float(data.get("exit_price", 0))
    lot_size = float(data.get("lot_size", 0))
    leverage = float(data.get("leverage", 1))
    trade_type = data.get("trade_type", "BUY")

    return {
    "profit": calculate_profit(entry_price, exit_price, lot_size, trade_type)
}


def load_payload(args: Any) -> Dict[str, Any]:
    if getattr(args, "input_file", None):
        with open(args.input_file, "r", encoding="utf-8") as file:
            return json.load(file)

    if getattr(args, "input", None):
        return json.loads(args.input)

    import sys
    return json.loads(sys.stdin.read() or "{}")


def main() -> None:
    import argparse
    parser = argparse.ArgumentParser(description="Trading calculation CLI")
    parser.add_argument("--mode", choices=["single", "summary"], default="single")
    parser.add_argument("--input", help="JSON input with trade data", required=False)
    parser.add_argument("--input-file", help="Path to JSON input file", required=False)
    args = parser.parse_args()

    payload = load_payload(args)
    if args.mode == "single":
        result = calculate_single_trade(payload)
    else:
        trades = payload.get("trades", []) if isinstance(payload, dict) else payload
        fee_per_trade = float(payload.get("fee_per_trade", 0)) if isinstance(payload, dict) else 0
        result = calculate_summary(trades, fee_per_trade)

    print(json.dumps(result))


if __name__ == "__main__":
    main()
 
 
 
 