<?php
namespace ALF\Guards;

abstract class Guard {

    abstract public function handle($continue);
}
