"""
Forex Market Trading Calculations
Handles calculations for Forex market trades.
"""

import json
import sys
from typing import List, Dict, Any


USD_TO_INR = 90  # approx rate

def calculate_pips(entry_price: float, exit_price: float, trade_type: str) -> float:
    """Calculate pips for Forex trade."""
    trade_type = trade_type.upper()
    pip_multiplier = 10000  # For 4-decimal place currencies

    if trade_type == "BUY":
        return (exit_price - entry_price) * pip_multiplier
    elif trade_type == "SELL":
        return (entry_price - exit_price) * pip_multiplier
    else:
        raise ValueError("Invalid trade type. Must be BUY or SELL")


def calculate_forex_profit(entry_price: float, exit_price: float, lot_size: float, trade_type: str) -> float:
    """Calculate profit/loss for Forex trade in INR."""
    pips = calculate_pips(entry_price, exit_price, trade_type)
    pip_value_per_lot = 10  # $10 per pip per standard lot

    profit_usd = pips * lot_size * pip_value_per_lot
    profit_inr = profit_usd * USD_TO_INR

    return round(profit_inr, 2)


def calculate_forex_summary(trades: List[Dict[str, Any]]) -> Dict[str, Any]:
    """Calculate summary statistics for Forex market trades."""
    total_trades = len(trades)
    if total_trades == 0:
        return {
            "profit": 0.0,
            "win_rate": 0.0,
            "total_trades": 0
        }

    total_profit = 0.0
    wins = 0

    for trade in trades:
        entry_price = float(trade.get("entry_price", 0))
        exit_price = float(trade.get("exit_price", 0))
        lot_size = float(trade.get("lot_size", 0))
        trade_type = trade.get("trade_type", "BUY")

        profit = calculate_forex_profit(entry_price, exit_price, lot_size, trade_type)
        total_profit += profit

        if profit > 0:
            wins += 1

    win_rate = round((wins / total_trades) * 100, 2) if total_trades > 0 else 0.0

    return {
        "profit": round(total_profit, 2),
        "win_rate": win_rate,
        "total_trades": total_trades
    }


def load_payload(args: Any) -> Dict[str, Any]:
    if getattr(args, "input_file", None):
        with open(args.input_file, "r", encoding="utf-8-sig") as file:
            return json.load(file)

    if getattr(args, "input", None):
        return json.loads(args.input)

    import sys
    return json.loads(sys.stdin.read() or "{}")


def main() -> None:
    import argparse
    parser = argparse.ArgumentParser(description="Forex market trading calculation CLI")
    parser.add_argument("--mode", choices=["single", "summary"], default="single")
    parser.add_argument("--input", help="JSON input with trade data", required=False)
    parser.add_argument("--input-file", help="Path to JSON input file", required=False)
    args = parser.parse_args()

    payload = load_payload(args)
    if args.mode == "single":
        result = calculate_single_trade(payload)
    else:
        trades = payload.get("trades", []) if isinstance(payload, dict) else payload
        result = calculate_forex_summary(trades)

    print(json.dumps(result))


def calculate_single_trade(data: Dict[str, Any]) -> Dict[str, Any]:
    entry_price = float(data.get("entry_price", 0))
    exit_price = float(data.get("exit_price", 0))
    lot_size = float(data.get("lot_size", 0))
    trade_type = data.get("trade_type", "BUY")

    profit = calculate_forex_profit(entry_price, exit_price, lot_size, trade_type)
    win_rate = 100.0 if profit > 0 else 0.0

    return {
        "profit": round(profit, 2),
        "win_rate": win_rate,
        "total_trades": 1
    }


if __name__ == "__main__":
    main()