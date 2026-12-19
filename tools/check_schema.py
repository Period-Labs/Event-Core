#!/usr/bin/env python3
"""Checks the JSON Schema against the conformance data without using any Event Core implementation."""
import json
import pathlib
import sys

from jsonschema import Draft202012Validator

ROOT = pathlib.Path(__file__).resolve().parent.parent
schema = json.loads((ROOT / "schemas/event-core-io-0.1.schema.json").read_text(encoding="utf-8"))
Draft202012Validator.check_schema(schema)
validators = {
    name: Draft202012Validator({"$defs": schema["$defs"], "$ref": f"#/$defs/{name}"})
    for name in ("event", "record", "time")
}
checked = 0
problems = []


def check(where, name, document, valid):
    global checked
    checked += 1
    if validators[name].is_valid(document) != valid:
        problems.append(f"{where}: schema should {'accept' if valid else 'reject'} this {name}")


for path in sorted((ROOT / "conformance/vectors").glob("*.json")):
    for case in json.loads(path.read_text(encoding="utf-8"))["cases"]:
        where = f"{path.stem}/{case['id']}"
        valid = case.get("schema") != "invalid"
        result = case["expect"].get("result", {})
        for name in ("event", "record", "time"):
            if name in case["input"]:
                check(where, name, case["input"][name], valid)
            if name in result:
                check(where + " result", name, result[name], True)
        if "result" in case["expect"]:
            for name in ("event", "record"):
                for document in case["input"].get(name + "s", []):
                    check(where, name, document, True)
for path in sorted((ROOT / "conformance/scenarios").glob("*.json")):
    for step in json.loads(path.read_text(encoding="utf-8"))["steps"]:
        for name, document in step["expect"].get("result", {}).items():
            check(f"{path.stem}/{step['id']}", name, document, True)

print("\n".join(problems + [f"{checked} documents checked, {len(problems)} problems"]))
sys.exit(1 if problems else 0)
