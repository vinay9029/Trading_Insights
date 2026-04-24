"""
Indian Stock Market Trading Calculations
Handles calculations for Indian market trades.
"""

import json
import sys
from typing import List, Dict, Any


def calculate_indian_trade_profit(buy_price: float, sell_price: float, quantity: int) -> float:
    """Calculate profit/loss for a single Indian market trade."""
    return (sell_price - buy_price) * quantity


def calculate_profit_percentage(profit: float, buy_price: float, quantity: int) -> float:
    """Calculate profit percentage for Indian market."""
    total_investment = buy_price * quantity
    if total_investment == 0:
        return 0.0
    return round((profit / total_investment) * 100, 2)


def calculate_indian_summary(trades: List[Dict[str, Any]]) -> Dict[str, Any]:
    """Calculate summary statistics for Indian market trades."""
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
        buy_price = float(trade.get("buy_price", 0))
        sell_price = float(trade.get("sell_price", 0))
        quantity = int(trade.get("quantity", 0))

        profit = calculate_indian_trade_profit(buy_price, sell_price, quantity)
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
    parser = argparse.ArgumentParser(description="Indian market trading calculation CLI")
    parser.add_argument("--mode", choices=["single", "summary"], default="single")
    parser.add_argument("--input", help="JSON input with trade data", required=False)
    parser.add_argument("--input-file", help="Path to JSON input file", required=False)
    args = parser.parse_args()

    payload = load_payload(args)
    if args.mode == "single":
        result = calculate_single_trade(payload)
    else:
        trades = payload.get("trades", []) if isinstance(payload, dict) else payload
        result = calculate_indian_summary(trades)

    print(json.dumps(result))


def calculate_single_trade(data: Dict[str, Any]) -> Dict[str, Any]:
    buy_price = float(data.get("buy_price", 0))
    sell_price = float(data.get("sell_price", 0))
    quantity = int(data.get("quantity", 0))

    profit = calculate_indian_trade_profit(buy_price, sell_price, quantity)
    win_rate = 100.0 if profit > 0 else 0.0

    return {
        "profit": round(profit, 2),
        "win_rate": win_rate,
        "total_trades": 1
    }


if __name__ == "__main__":
    main()